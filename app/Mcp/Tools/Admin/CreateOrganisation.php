<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a client organisation. Optionally share collections with it and add the contacts (people) who can sign in, all in one call. Contacts sign in with their email address; nothing is emailed to them automatically.')]
class CreateOrganisation extends AdminTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'alpha_dash', 'max:255', Rule::unique('organisations', 'slug')],
            'accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo_url' => ['nullable', 'url', 'max:2048'],
            'welcome_message' => ['nullable', 'string', 'max:2000'],
            'mcp_allowed' => ['nullable', 'boolean'],
            'collection_ids' => ['nullable', 'array'],
            'collection_ids.*' => ['integer', 'exists:collections,id'],
            'contacts' => ['nullable', 'array', 'max:50'],
            'contacts.*.name' => ['required', 'string', 'max:255'],
            'contacts.*.email' => ['required', 'email', 'max:255', 'distinct:ignore_case'],
        ], [
            'accent_color.regex' => 'accent_color must be a hex colour like #2563eb.',
        ]);

        $taken = User::whereIn(DB::raw('lower(email)'), collect($data['contacts'] ?? [])->pluck('email')->map(fn ($e) => Str::lower($e)))->pluck('email');
        if ($taken->isNotEmpty()) {
            return Response::error('These emails already belong to someone, so they can\'t be added: '.$taken->implode(', ').'. Nothing was created.');
        }

        $organisation = DB::transaction(function () use ($data) {
            $organisation = Organisation::create([
                ...collect($data)->only(['name', 'slug', 'accent_color', 'logo_url', 'welcome_message'])->all(),
                'mcp_allowed' => $data['mcp_allowed'] ?? true,
            ]);

            $organisation->collections()->sync($data['collection_ids'] ?? []);

            foreach ($data['contacts'] ?? [] as $contact) {
                $organisation->users()->create(['name' => $contact['name'], 'email' => Str::lower($contact['email'])]);
            }

            return $organisation;
        });

        return Response::structured(['created' => $this->organisationSummary($organisation->fresh())]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('Business name, e.g. "Harbour Cafe".')->required(),
            'slug' => $schema->string()->description('Optional URL-safe identifier; generated from the name if omitted.'),
            'accent_color' => $schema->string()->description('Brand colour for their knowledge base, as hex, e.g. "#0f766e".'),
            'logo_url' => $schema->string()->description('URL of their logo (transparent PNG or SVG works best).'),
            'welcome_message' => $schema->string()->description('Shown on their knowledge base home page.'),
            'mcp_allowed' => $schema->boolean()->description('Whether their contacts may connect AI apps (default true).'),
            'collection_ids' => $schema->array()->items($schema->integer())->description('Collections they can see (see list-collections).'),
            'contacts' => $schema->array()->items($schema->object([
                'name' => $schema->string()->required(),
                'email' => $schema->string()->required(),
            ]))->description('People who can sign in, e.g. [{"name": "Sam", "email": "sam@harbourcafe.com.au"}].'),
        ];
    }
}

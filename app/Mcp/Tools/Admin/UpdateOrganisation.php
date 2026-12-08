<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Organisation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Update an organisation. Only the fields you pass change. collection_ids replaces the full list of collections it can see; use add_collection_ids / remove_collection_ids to change just some.')]
class UpdateOrganisation extends AdminTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $organisation = Organisation::find($request->get('id'));

        if (! $organisation) {
            return Response::error('Organisation not found. Use list-organisations for ids.');
        }

        $data = $request->validate([
            'id' => ['required', 'integer'],
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'alpha_dash', 'max:255', Rule::unique('organisations', 'slug')->ignore($organisation)],
            'accent_color' => ['sometimes', 'nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'welcome_message' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'mcp_allowed' => ['sometimes', 'boolean'],
            'collection_ids' => ['sometimes', 'array'],
            'collection_ids.*' => ['integer', 'exists:collections,id'],
            'add_collection_ids' => ['sometimes', 'array'],
            'add_collection_ids.*' => ['integer', 'exists:collections,id'],
            'remove_collection_ids' => ['sometimes', 'array'],
            'remove_collection_ids.*' => ['integer'],
        ]);

        $organisation->update(collect($data)->only(['name', 'slug', 'accent_color', 'logo_url', 'welcome_message', 'mcp_allowed'])->all());

        if (array_key_exists('collection_ids', $data)) {
            $organisation->collections()->sync($data['collection_ids']);
        }
        if (! empty($data['add_collection_ids'])) {
            $organisation->collections()->syncWithoutDetaching($data['add_collection_ids']);
        }
        if (! empty($data['remove_collection_ids'])) {
            $organisation->collections()->detach($data['remove_collection_ids']);
        }

        return Response::structured(['updated' => $this->organisationSummary($organisation->fresh())]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Organisation id.')->required(),
            'name' => $schema->string(),
            'slug' => $schema->string(),
            'accent_color' => $schema->string()->description('Hex colour, e.g. "#2563eb".'),
            'logo_url' => $schema->string(),
            'welcome_message' => $schema->string(),
            'mcp_allowed' => $schema->boolean()->description('Turning this off stops their contacts using AI apps with the knowledge base.'),
            'collection_ids' => $schema->array()->items($schema->integer())->description('Replaces every collection they can see.'),
            'add_collection_ids' => $schema->array()->items($schema->integer())->description('Share these collections too.'),
            'remove_collection_ids' => $schema->array()->items($schema->integer())->description('Stop sharing these collections.'),
        ];
    }
}

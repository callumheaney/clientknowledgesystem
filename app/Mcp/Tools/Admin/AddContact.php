<?php

namespace App\Mcp\Tools\Admin;

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Add a contact (a person who can sign in) to an organisation. They sign in at the knowledge base with this email address and an emailed code; nothing is sent to them now.')]
class AddContact extends AdminTool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate([
            'organisation_id' => ['required', 'integer', 'exists:organisations,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = Str::lower(trim($data['email']));
        $existing = User::whereRaw('lower(email) = ?', [$email])->first();

        if ($existing) {
            $where = $existing->organisation?->name ?? ($existing->isAdmin() ? 'an admin account' : 'another account');

            return Response::error("{$email} already belongs to {$existing->name} ({$where}), so it can't be added again.");
        }

        $organisation = Organisation::findOrFail($data['organisation_id']);
        $contact = $organisation->users()->create(['name' => $data['name'], 'email' => $email]);

        return Response::structured([
            'added' => ['id' => $contact->id, 'name' => $contact->name, 'email' => $contact->email, 'organisation' => $organisation->name],
            'sign_in_url' => route('login'),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'organisation_id' => $schema->integer()->description('Organisation id (see list-organisations).')->required(),
            'name' => $schema->string()->description('Their full name.')->required(),
            'email' => $schema->string()->description('The email address they will sign in with.')->required(),
        ];
    }
}

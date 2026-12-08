<?php

namespace App\Mcp\Tools\Admin;

use App\Models\User;
use App\Support\McpTokens;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
#[Description('Remove a contact from an organisation so they can no longer sign in (their connected AI apps are disconnected too). Only do this when the user explicitly asks.')]
class RemoveContact extends AdminTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'organisation_id' => ['required', 'integer'],
            'contact' => ['required', 'string', 'max:255'],
        ]);

        $contact = User::where('organisation_id', $data['organisation_id'])
            ->where(fn ($q) => ctype_digit($data['contact'])
                ? $q->whereKey((int) $data['contact'])
                : $q->whereRaw('lower(email) = ?', [Str::lower(trim($data['contact']))]))
            ->first();

        if (! $contact) {
            return Response::error('No contact with that id or email in this organisation. Use get-organisation to see its contacts.');
        }

        if ($contact->isAdmin()) {
            return Response::error("{$contact->name} is an admin; remove their admin access in the web admin first.");
        }

        McpTokens::revokeAll($contact, 'client');
        $contact->delete();

        return Response::text("Removed {$contact->name} <{$contact->email}>. They can no longer sign in.");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'organisation_id' => $schema->integer()->description('Organisation id.')->required(),
            'contact' => $schema->string()->description('The contact\'s id or email address.')->required(),
        ];
    }
}

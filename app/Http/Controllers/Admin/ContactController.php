<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\User;
use App\Support\McpTokens;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ContactController extends Controller
{
    public function store(Request $request, Organisation $organisation): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
        ]);

        $organisation->users()->create([
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
        ]);

        return back()->with('success', $data['name'].' can now log in with '.$data['email'].'.');
    }

    public function update(Request $request, Organisation $organisation, User $contact): RedirectResponse
    {
        abort_unless($contact->organisation_id === $organisation->id, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($contact)],
            'mcp_enabled' => ['boolean'],
        ]);

        $contact->update([...$data, 'email' => Str::lower($data['email'])]);

        if (! $contact->mcp_enabled) {
            McpTokens::revokeAll($contact, 'client');
        }

        return back()->with('success', 'Contact saved.');
    }

    public function destroy(Organisation $organisation, User $contact): RedirectResponse
    {
        abort_unless($contact->organisation_id === $organisation->id, 404);
        abort_if($contact->isAdmin(), 422, 'Remove admin access first.');

        McpTokens::revokeAll($contact, 'admin');
        $contact->delete();

        return back()->with('success', 'Contact removed.');
    }
}

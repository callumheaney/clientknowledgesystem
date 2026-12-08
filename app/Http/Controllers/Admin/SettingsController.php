<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\MailSettings;
use App\Support\McpTokens;
use App\Support\PassportKeys;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('admin/settings', [
            'admins' => User::where('is_admin', true)->orderBy('name')->get(['id', 'name', 'email', 'last_login_at']),
            'mcp' => [
                'admin_url' => route('mcp.admin'),
                'client_url' => route('mcp.client'),
                'tokens' => McpTokens::list($request->user(), 'admin'),
                'keys' => PassportKeys::status(),
            ],
            'mail' => MailSettings::forAdmin(),
            'hasPassword' => $request->user()->hasPassword(),
        ]);
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $user = User::firstOrNew(['email' => Str::lower($data['email'])]);
        $user->name = $user->exists ? $user->name : $data['name'];
        $user->is_admin = true;
        $user->save();

        return back()->with('success', $user->name.' is now an admin.');
    }

    public function destroyAdmin(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, "You can't remove your own admin access.");

        $user->forceFill(['is_admin' => false, 'password' => null])->save();
        McpTokens::revokeAll($user, 'admin');

        if ($user->organisation_id === null) {
            $user->delete();
        }

        return back()->with('success', 'Admin access removed.');
    }

    public function createToken(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);

        $token = McpTokens::create($request->user(), $data['name'], 'admin');

        return back()->with('token', $token)->with('success', 'Token created. Copy it now, it will not be shown again.');
    }

    public function revokeToken(Request $request, string $token): RedirectResponse
    {
        McpTokens::revoke($request->user(), $token);

        return back()->with('success', 'Token revoked.');
    }
}

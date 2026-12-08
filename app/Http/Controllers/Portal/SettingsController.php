<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Support\McpTokens;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user()->load('organisation');

        return Inertia::render('portal/settings', [
            'mcp' => [
                'enabled' => $user->mcp_enabled,
                'allowed' => (bool) $user->organisation?->mcp_allowed,
                'has_organisation' => $user->organisation !== null,
                'url' => route('mcp.client'),
                'tokens' => McpTokens::list($user, 'client'),
            ],
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);

        $request->user()->update($data);

        return back()->with('success', 'Profile updated.');
    }

    public function updateMcp(Request $request): RedirectResponse
    {
        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        $user = $request->user();

        abort_if($data['enabled'] && ! $user->organisation?->mcp_allowed, 403, 'MCP access is not available for your organisation.');

        $user->update(['mcp_enabled' => $data['enabled']]);

        if (! $data['enabled']) {
            McpTokens::revokeAll($user, 'client');
        }

        return back()->with('success', $data['enabled'] ? 'MCP access turned on.' : 'MCP access turned off and all connections revoked.');
    }

    public function createToken(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $user = $request->user();

        abort_unless($user->canUseClientMcp(), 403, 'Turn on MCP access first.');

        $token = McpTokens::create($user, $data['name'], 'client');

        return back()->with('token', $token)->with('success', 'Token created. Copy it now, it will not be shown again.');
    }

    public function revokeToken(Request $request, string $token): RedirectResponse
    {
        McpTokens::revoke($request->user(), $token);

        return back()->with('success', 'Access revoked.');
    }
}

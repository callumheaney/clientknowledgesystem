<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The client MCP server is opt-in: the user must switch it on in their settings,
 * and their organisation must allow it.
 */
class EnsureClientMcpAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canUseClientMcp()) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $request->input('id'),
                'error' => [
                    'code' => -32001,
                    'message' => 'MCP access is turned off for this account. Turn it on under Settings → AI & MCP in the knowledge base.',
                ],
            ], 403);
        }

        return $next($request);
    }
}

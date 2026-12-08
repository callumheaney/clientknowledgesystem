<?php

namespace App\Support;

use App\Models\User;
use Laravel\Mcp\Server\Registrar;
use Laravel\Passport\Token;

/**
 * Personal access tokens and OAuth connections (e.g. a Claude.ai connector) for the MCP servers.
 * Both are Passport access tokens; personal tokens are named, OAuth ones carry the client name.
 */
class McpTokens
{
    public const ADMIN_SCOPE = 'kb:admin';

    public static function create(User $user, string $name, string $kind): string
    {
        $scopes = $kind === 'admin' ? [Registrar::OAUTH_SCOPE, self::ADMIN_SCOPE] : [Registrar::OAUTH_SCOPE];

        return $user->createToken($name, $scopes)->accessToken;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function list(User $user, string $kind): array
    {
        return $user->tokens()
            ->with('client')
            ->where('revoked', false)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('created_at')
            ->get()
            ->filter(fn (Token $t) => $kind === 'admin' || ! in_array(self::ADMIN_SCOPE, $t->scopes ?? [], true))
            ->map(fn (Token $t) => [
                'id' => $t->id,
                'name' => $t->name ?: ($t->client?->name ?? 'Connected app'),
                'type' => $t->client?->hasGrantType('personal_access') ? 'token' : 'oauth',
                'scopes' => $t->scopes,
                'created_at' => $t->created_at?->toIso8601String(),
                'expires_at' => $t->expires_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    public static function revoke(User $user, string $tokenId): void
    {
        $token = $user->tokens()->whereKey($tokenId)->firstOrFail();
        $token->revoke();
        $token->refreshToken?->revoke();
    }

    public static function revokeAll(User $user, string $kind): void
    {
        $user->tokens()->where('revoked', false)->get()
            ->filter(fn (Token $t) => $kind === 'admin' || ! in_array(self::ADMIN_SCOPE, $t->scopes ?? [], true))
            ->each(function (Token $t) {
                $t->revoke();
                $t->refreshToken?->revoke();
            });
    }
}

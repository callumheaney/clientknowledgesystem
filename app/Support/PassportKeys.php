<?php

namespace App\Support;

use Laravel\Passport\Passport;
use RuntimeException;

/**
 * The RSA key pair Passport signs MCP access tokens with.
 *
 * On Laravel Cloud the keys must come from PASSPORT_PRIVATE_KEY / PASSPORT_PUBLIC_KEY
 * (files in storage/ don't persist). Environment editors often mangle multi-line values,
 * so keys are normalised here, and their state is reported in Admin → Settings → MCP.
 */
class PassportKeys
{
    /**
     * Repair common copy/paste damage: surrounding quotes, literal "\n", and line
     * breaks collapsed into spaces or removed entirely.
     */
    public static function normalize(?string $key): ?string
    {
        if ($key === null || trim($key) === '') {
            return null;
        }

        $key = trim(str_replace(['\\n', "\r\n", "\r"], "\n", trim($key)), " \t\n\"'");

        if (! preg_match('/-----BEGIN ([A-Z ]+)-----(.*?)-----END \1-----/s', $key, $m)) {
            return $key; // Not PEM; let Passport report it.
        }

        $body = preg_replace('/\s+/', '', $m[2]);

        return "-----BEGIN {$m[1]}-----\n".chunk_split($body, 64, "\n")."-----END {$m[1]}-----\n";
    }

    /**
     * Normalise the configured keys in place. Call early in boot.
     */
    public static function normalizeConfig(): void
    {
        foreach (['private_key', 'public_key'] as $name) {
            $value = config("passport.{$name}");

            if (is_string($value) && $value !== '') {
                config(["passport.{$name}" => static::normalize($value)]);
            }
        }
    }

    /**
     * @return array{ok: bool, source: string, message: string}
     */
    public static function status(): array
    {
        $privatePem = config('passport.private_key');
        $publicPem = config('passport.public_key');
        $source = 'env';

        if (blank($privatePem) && blank($publicPem)) {
            $source = 'files';
            $privateFile = Passport::keyPath('oauth-private.key');
            $publicFile = Passport::keyPath('oauth-public.key');
            $privatePem = is_readable($privateFile) ? file_get_contents($privateFile) : null;
            $publicPem = is_readable($publicFile) ? file_get_contents($publicFile) : null;
        }

        if (blank($privatePem) || blank($publicPem)) {
            return [
                'ok' => false,
                'source' => $source,
                'message' => 'The Passport keys are missing, so AI apps can\'t sign in. Set PASSPORT_PRIVATE_KEY and PASSPORT_PUBLIC_KEY (run `php artisan kb:passport-keys --generate`).',
            ];
        }

        $private = @openssl_pkey_get_private((string) $privatePem);
        $public = @openssl_pkey_get_public((string) $publicPem);

        if ($private === false || $public === false) {
            return [
                'ok' => false,
                'source' => $source,
                'message' => sprintf(
                    'The Passport %s key can\'t be read, so AI apps can\'t sign in. It was probably damaged when it was pasted; generate a new pair with `php artisan kb:passport-keys --generate`.',
                    $private === false ? 'private' : 'public',
                ),
            ];
        }

        if (openssl_pkey_get_details($private)['key'] !== openssl_pkey_get_details($public)['key']) {
            return [
                'ok' => false,
                'source' => $source,
                'message' => 'PASSPORT_PRIVATE_KEY and PASSPORT_PUBLIC_KEY are not a matching pair. Set both from the same `php artisan kb:passport-keys --generate` run.',
            ];
        }

        return [
            'ok' => true,
            'source' => $source,
            'message' => $source === 'env' ? 'Keys loaded from PASSPORT_PRIVATE_KEY / PASSPORT_PUBLIC_KEY.' : 'Keys loaded from storage/oauth-*.key.',
        ];
    }

    /**
     * @return array{private: string, public: string}
     */
    public static function generate(): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 4096, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

        if ($key === false || ! openssl_pkey_export($key, $private)) {
            throw new RuntimeException('Couldn\'t generate an RSA key: '.openssl_error_string());
        }

        return ['private' => $private, 'public' => openssl_pkey_get_details($key)['key']];
    }

    /**
     * A single-line .env value (newlines written as \n, which Passport expands).
     */
    public static function toEnvValue(string $pem): string
    {
        return '"'.str_replace("\n", '\\n', trim($pem)).'"';
    }
}

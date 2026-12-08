<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Outgoing email settings managed in Admin → Settings.
 *
 * When Postmark is switched on, mail is sent through Postmark's SMTP server
 * (smtp.postmarkapp.com:587, STARTTLS) using the Server API token as both the
 * SMTP username and password. When it's off, the MAIL_* values in .env apply.
 */
class MailSettings
{
    public const HOST = 'smtp.postmarkapp.com';

    public const PORT = 587;

    private const CACHE_KEY = 'settings.mail';

    private const KEYS = ['postmark_enabled', 'postmark_token', 'postmark_stream', 'from_address', 'from_name'];

    /**
     * @return array{postmark_enabled: bool, postmark_token: ?string, postmark_stream: string, from_address: ?string, from_name: ?string}
     */
    public static function get(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::whereIn('key', self::KEYS)->pluck('value', 'key')->all());

        $token = null;
        if (filled($stored['postmark_token'] ?? null)) {
            try {
                $token = Crypt::decryptString($stored['postmark_token']);
            } catch (DecryptException) {
                $token = null; // APP_KEY changed; the token has to be entered again.
            }
        }

        return [
            'postmark_enabled' => (bool) ($stored['postmark_enabled'] ?? false),
            'postmark_token' => $token,
            'postmark_stream' => ($stored['postmark_stream'] ?? null) ?: 'outbound',
            'from_address' => $stored['from_address'] ?? null,
            'from_name' => $stored['from_name'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $values  Pass postmark_token only to change it.
     */
    public static function save(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! in_array($key, self::KEYS, true)) {
                continue;
            }

            if ($key === 'postmark_token') {
                $value = filled($value) ? Crypt::encryptString(trim((string) $value)) : null;
            } elseif ($key === 'postmark_enabled') {
                $value = $value ? '1' : '0';
            } else {
                $value = filled($value) ? trim((string) $value) : null;
            }

            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);

        // Forget any mailer already built in this request so the next send uses the new settings.
        if (app()->resolved('mail.manager')) {
            app('mail.manager')->forgetMailers();
            static::apply();
        }
    }

    public static function usingPostmark(): bool
    {
        $settings = static::get();

        return $settings['postmark_enabled'] && filled($settings['postmark_token']);
    }

    /**
     * Point Laravel's mail config at Postmark when it's switched on. Called when the
     * mail manager is first resolved, so requests that send no email don't touch the database.
     */
    public static function apply(): void
    {
        try {
            $settings = static::get();
        } catch (Throwable) {
            return; // e.g. before migrations have run
        }

        $env = config('mail.env', []);

        config([
            'mail.from.address' => $settings['from_address'] ?: ($env['from']['address'] ?? config('mail.from.address')),
            'mail.from.name' => $settings['from_name'] ?: ($env['from']['name'] ?? config('mail.from.name')),
        ]);

        if (! $settings['postmark_enabled'] || blank($settings['postmark_token'])) {
            config(['mail.default' => $env['default'] ?? config('mail.default')]);

            return;
        }

        config([
            'mail.default' => 'postmark_smtp',
            'mail.mailers.postmark_smtp' => [
                'transport' => 'smtp',
                'scheme' => 'smtp',
                'host' => self::HOST,
                'port' => self::PORT,
                'username' => $settings['postmark_token'],
                'password' => $settings['postmark_token'],
                'timeout' => 15,
                'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST),
            ],
        ]);
    }

    /**
     * Postmark picks the message stream from this header (defaults to "outbound").
     */
    public static function messageStream(): ?string
    {
        return static::usingPostmark() ? static::get()['postmark_stream'] : null;
    }

    /**
     * What the admin page shows: never the token itself.
     *
     * @return array<string, mixed>
     */
    public static function forAdmin(): array
    {
        $settings = static::get();
        $env = config('mail.env', []);

        return [
            'postmark_enabled' => $settings['postmark_enabled'],
            'has_token' => filled($settings['postmark_token']),
            'token_hint' => filled($settings['postmark_token']) ? '••••'.substr($settings['postmark_token'], -4) : null,
            'postmark_stream' => $settings['postmark_stream'],
            'from_address' => $settings['from_address'],
            'from_name' => $settings['from_name'],
            'active_mailer' => static::usingPostmark() ? 'postmark' : (string) ($env['default'] ?? config('mail.default')),
            'env_from_address' => (string) ($env['from']['address'] ?? ''),
            'env_from_name' => (string) ($env['from']['name'] ?? ''),
        ];
    }
}

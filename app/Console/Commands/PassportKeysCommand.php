<?php

namespace App\Console\Commands;

use App\Support\PassportKeys;
use Illuminate\Console\Command;
use Laravel\Passport\Passport;

/**
 * Check the keys AI-app (MCP) sign-in depends on, or print new ones for Laravel Cloud.
 *
 *   php artisan kb:passport-keys              # check the current keys
 *   php artisan kb:passport-keys --generate   # print a new pair as two .env lines
 *   php artisan kb:passport-keys --from-files # print storage/oauth-*.key as .env lines
 */
class PassportKeysCommand extends Command
{
    protected $signature = 'kb:passport-keys
        {--generate : Print a brand new key pair as PASSPORT_PRIVATE_KEY / PASSPORT_PUBLIC_KEY lines}
        {--from-files : Print the keys in storage/oauth-*.key as .env lines}';

    protected $description = 'Check or generate the Passport keys used for MCP sign-in';

    public function handle(): int
    {
        if ($this->option('generate')) {
            $keys = PassportKeys::generate();
            $this->printEnv($keys['private'], $keys['public']);
            $this->newLine();
            $this->components->warn('Replacing existing keys signs out every connected AI app; people will need to reconnect.');

            return self::SUCCESS;
        }

        if ($this->option('from-files')) {
            $private = Passport::keyPath('oauth-private.key');
            $public = Passport::keyPath('oauth-public.key');

            if (! is_readable($private) || ! is_readable($public)) {
                $this->components->error('No key files found. Run `php artisan passport:keys` first, or use --generate.');

                return self::FAILURE;
            }

            $this->printEnv(file_get_contents($private), file_get_contents($public));

            return self::SUCCESS;
        }

        $status = PassportKeys::status();

        $status['ok'] ? $this->components->info($status['message']) : $this->components->error($status['message']);

        return $status['ok'] ? self::SUCCESS : self::FAILURE;
    }

    private function printEnv(string $private, string $public): void
    {
        $this->line('Add these two lines to your environment variables (in Laravel Cloud, the environment variables for the environment), then redeploy:');
        $this->newLine();
        $this->line('PASSPORT_PRIVATE_KEY='.PassportKeys::toEnvValue($private));
        $this->line('PASSPORT_PUBLIC_KEY='.PassportKeys::toEnvValue($public));
    }
}

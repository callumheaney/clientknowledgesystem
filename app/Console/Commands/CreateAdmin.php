<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Prompts\Exceptions\NonInteractiveValidationException;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Create an admin (or promote an existing user) and set their password.
 *
 *   php artisan kb:admin                                  # asks for everything (local terminal)
 *   php artisan kb:admin you@example.com --name="You"     # asks for the password
 *   php artisan kb:admin you@example.com --name="You" --password="…"   # no prompts: Laravel Cloud's Commands tab, CI
 */
class CreateAdmin extends Command
{
    protected $signature = 'kb:admin
        {email? : The admin\'s email address}
        {--name= : Their name (new users only, unless --update-name)}
        {--password= : Their password (asked for securely if omitted)}
        {--no-password : Don\'t set a password; they\'ll sign in with emailed codes only}
        {--update-name : Also change the name of an existing user}';

    protected $description = 'Create an admin user, or make an existing user an admin, and set their password';

    private const USAGE = 'php artisan kb:admin you@example.com --name="Your Name" --password="at-least-12-characters"';

    public function handle(): int
    {
        try {
            return $this->createAdmin();
        } catch (NonInteractiveValidationException) {
            // Laravel Cloud's Commands tab (and CI) can't answer prompts.
            $this->components->error('This needs all the details on one line here, for example:');
            $this->line('  '.self::USAGE);

            return self::FAILURE;
        }
    }

    /**
     * Prompts only work in a real terminal, not in Laravel Cloud's Commands tab.
     */
    private function canPrompt(): bool
    {
        return $this->input->isInteractive()
            && (! function_exists('posix_isatty') || @posix_isatty(STDIN));
    }

    private function createAdmin(): int
    {
        $email = Str::lower(trim((string) ($this->argument('email') ?? text(
            label: 'Email address',
            required: true,
            validate: fn (string $value) => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.',
        ))));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->components->error('That isn\'t a valid email address.');

            return self::FAILURE;
        }

        $user = User::whereRaw('lower(email) = ?', [$email])->first();

        if ($user && ! $user->isAdmin() && $user->organisation_id && $this->canPrompt()
            && ! confirm("{$user->email} is a client contact. Make them an admin as well?", default: false)) {
            $this->components->warn('Nothing changed.');

            return self::FAILURE;
        }

        $name = $this->option('name');
        if (! $user && blank($name) && ! $this->canPrompt()) {
            $name = Str::headline(Str::before($email, '@'));
        } elseif (! $user && blank($name)) {
            $name = text(label: 'Name', required: true, default: Str::headline(Str::before($email, '@')));
        }

        $plain = null;
        if (! $this->option('no-password')) {
            if ($this->option('password') === null && ! $this->canPrompt()) {
                $this->components->error('Add --password="…" (or --no-password) when running without prompts, for example:');
                $this->line('  '.self::USAGE);

                return self::FAILURE;
            }

            $plain = $this->option('password') ?? $this->askForPassword();

            $validator = Validator::make(['password' => $plain], ['password' => ['required', 'string', Password::min(12)]]);
            if ($validator->fails()) {
                $this->components->error($validator->errors()->first('password'));

                return self::FAILURE;
            }
        }

        $user ??= new User(['email' => $email]);

        if (! $user->exists || ($this->option('update-name') && filled($name))) {
            $user->name = $name;
        }

        $user->is_admin = true;
        $user->email_verified_at ??= now();

        if ($plain !== null) {
            $user->password = $plain;
        }

        $created = ! $user->exists;
        $user->save();

        $this->components->info(sprintf(
            '%s %s is %s admin%s.',
            $user->name,
            "<{$user->email}>",
            $created ? 'now an' : 'an',
            $plain !== null ? ' and can sign in with their password or an emailed code' : ' (emailed codes only)',
        ));

        return self::SUCCESS;
    }

    private function askForPassword(): string
    {
        $first = password(label: 'Password', required: true, hint: 'At least 12 characters.');
        $second = password(label: 'Confirm password', required: true);

        if ($first !== $second) {
            $this->components->error('The passwords don\'t match. Try again.');

            return $this->askForPassword();
        }

        return $first;
    }
}

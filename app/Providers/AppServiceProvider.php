<?php

namespace App\Providers;

use App\Support\MailSettings;
use App\Support\Markdown\MarkdownRenderer;
use App\Support\McpTokens;
use App\Support\PassportKeys;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Laravel\Mcp\Server\Registrar;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MarkdownRenderer::class);
    }

    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Repair Passport keys pasted into environment variables with damaged line breaks.
        PassportKeys::normalizeConfig();

        $this->configureMail();

        Passport::tokensCan([
            Registrar::OAUTH_SCOPE => 'Use the knowledge base on your behalf (only what your account can access)',
            McpTokens::ADMIN_SCOPE => 'Create and edit knowledge base content',
        ]);
        Passport::defaultScopes([Registrar::OAUTH_SCOPE]);

        Passport::tokensExpireIn(now()->addDays(30));
        Passport::refreshTokensExpireIn(now()->addDays(90));
        Passport::personalAccessTokensExpireIn(now()->addYear());

        // OAuth consent screen shown when a client connects an AI app (e.g. a Claude.ai connector).
        Passport::authorizationView(fn (array $parameters) => Inertia::render('auth/authorize', [
            'client' => ['name' => $parameters['client']->name],
            'scopes' => collect($parameters['scopes'])->map(fn ($scope) => $scope->description)->values(),
            'request' => [
                'state' => $parameters['request']->state,
                'client_id' => $parameters['client']->getKey(),
                'auth_token' => $parameters['authToken'],
            ],
            'csrf' => csrf_token(),
            'approveUrl' => route('passport.authorizations.approve'),
            'mcpEnabled' => $parameters['user']->canUseClientMcp() || $parameters['user']->isAdmin(),
        ])->toResponse($parameters['request']));
    }

    /**
     * Apply the Postmark settings from Admin → Settings when mail is first used.
     */
    private function configureMail(): void
    {
        // Remember the .env defaults so switching Postmark off can fall back to them.
        config(['mail.env' => ['default' => config('mail.default'), 'from' => config('mail.from')]]);

        $this->app->afterResolving('mail.manager', fn () => MailSettings::apply());

        Event::listen(MessageSending::class, function (MessageSending $event) {
            if ($stream = MailSettings::messageStream()) {
                $event->message->getHeaders()->addTextHeader('X-PM-Message-Stream', $stream);
            }
        });
    }
}

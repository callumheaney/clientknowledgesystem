<?php

namespace Tests;

use App\Models\Collection;
use App\Models\Guide;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Passport\ClientRepository;

abstract class TestCase extends BaseTestCase
{
    /**
     * Two organisations, each with a contact and a collection only they can see,
     * plus a shared collection and a draft guide.
     *
     * @return array<string, mixed>
     */
    protected function knowledgeBase(): array
    {
        $acme = Organisation::factory()->create(['name' => 'Acme']);
        $other = Organisation::factory()->create(['name' => 'Other Co']);

        $shared = Collection::factory()->create(['title' => 'Shared', 'slug' => 'shared']);
        $shared->organisations()->attach([$acme->id, $other->id]);

        $acmeOnly = Collection::factory()->create(['title' => 'Acme only', 'slug' => 'acme-only']);
        $acmeOnly->organisations()->attach($acme->id);

        $otherOnly = Collection::factory()->create(['title' => 'Other only', 'slug' => 'other-only']);
        $otherOnly->organisations()->attach($other->id);

        return [
            'acme' => $acme,
            'other' => $other,
            'acmeUser' => User::factory()->for($acme)->create(['email' => 'jo@acme.test']),
            'otherUser' => User::factory()->for($other)->create(),
            'admin' => User::factory()->admin()->create(),
            'sharedGuide' => Guide::factory()->for($shared)->create(['title' => 'Reset your router', 'slug' => 'reset-router', 'content' => "## Steps\n\nUnplug the router."]),
            'acmeGuide' => Guide::factory()->for($acmeOnly)->create(['title' => 'Acme website editing', 'slug' => 'website', 'content' => 'Acme secret router notes']),
            'otherGuide' => Guide::factory()->for($otherOnly)->create(['title' => 'Other router notes', 'slug' => 'other', 'content' => 'Other company router notes']),
            'draft' => Guide::factory()->for($acmeOnly)->draft()->create(['title' => 'Unfinished router draft', 'slug' => 'draft']),
        ];
    }

    protected function personalAccessClient(): void
    {
        app(ClientRepository::class)->createPersonalAccessGrantClient('Test', 'users');
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;

class DatabaseSeeder extends Seeder
{
    /**
     * Creates the first admin (ADMIN_EMAIL) and the Passport personal access client.
     * Safe to run more than once.
     */
    public function run(): void
    {
        $email = strtolower((string) env('ADMIN_EMAIL', 'admin@example.com'));

        User::firstOrCreate(
            ['email' => $email],
            ['name' => env('ADMIN_NAME', 'Admin'), 'is_admin' => true],
        )->forceFill(['is_admin' => true])->save();

        $hasPersonalClient = Client::query()->get()->contains(fn (Client $c) => $c->hasGrantType('personal_access') && ! $c->revoked);

        if (! $hasPersonalClient) {
            app(ClientRepository::class)->createPersonalAccessGrantClient(config('app.name').' Personal Access Client', 'users');
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_command_creates_an_admin_with_a_password(): void
    {
        $this->artisan('kb:admin', ['email' => 'Callum@Example.com', '--name' => 'Callum', '--password' => 'a-long-enough-password', '--no-interaction' => true])
            ->assertSuccessful();

        $user = User::where('email', 'callum@example.com')->firstOrFail();
        $this->assertTrue($user->isAdmin());
        $this->assertSame('Callum', $user->name);
        $this->assertTrue(Hash::check('a-long-enough-password', $user->password));
    }

    public function test_the_command_promotes_an_existing_user_and_rejects_short_passwords(): void
    {
        $user = User::factory()->create(['email' => 'jo@acme.test', 'name' => 'Jo']);

        $this->artisan('kb:admin', ['email' => 'jo@acme.test', '--password' => 'short', '--no-interaction' => true])->assertFailed();
        $this->assertFalse($user->fresh()->isAdmin());

        $this->artisan('kb:admin', ['email' => 'jo@acme.test', '--password' => 'a-long-enough-password', '--no-interaction' => true])->assertSuccessful();
        $this->assertTrue($user->fresh()->isAdmin());
        $this->assertSame('Jo', $user->fresh()->name, 'Existing names are kept');
    }

    public function test_the_command_needs_a_password_option_when_not_interactive(): void
    {
        $this->artisan('kb:admin', ['email' => 'x@example.com', '--name' => 'X', '--no-interaction' => true])->assertFailed();
        $this->artisan('kb:admin', ['email' => 'x@example.com', '--name' => 'X', '--no-password' => true, '--no-interaction' => true])->assertSuccessful();
        $this->assertFalse(User::where('email', 'x@example.com')->first()->hasPassword());
    }

    public function test_admins_can_sign_in_with_their_password(): void
    {
        $this->artisan('kb:admin', ['email' => 'admin@example.com', '--name' => 'Admin', '--password' => 'a-long-enough-password', '--no-interaction' => true]);

        $this->post('/login/password', ['email' => 'ADMIN@example.com', 'password' => 'wrong-password-here'])->assertSessionHasErrors('password');
        $this->assertGuest();

        $this->post('/login/password', ['email' => 'admin@example.com', 'password' => 'a-long-enough-password'])->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_clients_and_password_less_admins_cannot_use_password_sign_in(): void
    {
        $client = User::factory()->create(['email' => 'jo@acme.test']);
        $client->password = 'a-long-enough-password';
        $client->save();

        $this->post('/login/password', ['email' => 'jo@acme.test', 'password' => 'a-long-enough-password'])->assertSessionHasErrors('password');

        User::factory()->admin()->create(['email' => 'nopass@example.com']);
        $this->post('/login/password', ['email' => 'nopass@example.com', 'password' => ''])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_password_sign_in_is_rate_limited(): void
    {
        $this->artisan('kb:admin', ['email' => 'admin@example.com', '--name' => 'Admin', '--password' => 'a-long-enough-password', '--no-interaction' => true]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login/password', ['email' => 'admin@example.com', 'password' => 'wrong-password-here']);
        }

        $this->post('/login/password', ['email' => 'admin@example.com', 'password' => 'a-long-enough-password'])->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_admins_can_set_change_and_remove_their_password(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put('/admin/settings/password', ['password' => 'first-password-123', 'password_confirmation' => 'first-password-123'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('first-password-123', $admin->fresh()->password));

        $this->actingAs($admin->fresh())->put('/admin/settings/password', ['current_password' => 'nope', 'password' => 'second-password-123', 'password_confirmation' => 'second-password-123'])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($admin->fresh())->delete('/admin/settings/password', ['current_password' => 'first-password-123'])->assertSessionHasNoErrors();
        $this->assertFalse($admin->fresh()->hasPassword());
    }

    public function test_removing_admin_access_clears_the_password(): void
    {
        $me = User::factory()->admin()->create();
        $other = User::factory()->admin()->create(['organisation_id' => Organisation::factory()]);
        $other->password = 'a-long-enough-password';
        $other->save();

        $this->actingAs($me)->delete("/admin/settings/admins/{$other->id}")->assertRedirect();

        $this->assertFalse($other->fresh()->isAdmin());
        $this->assertFalse($other->fresh()->hasPassword());
    }

    public function test_signing_in_from_an_ai_app_returns_to_the_authorisation_with_a_full_page_load(): void
    {
        $this->artisan('kb:admin', ['email' => 'admin@example.com', '--name' => 'Admin', '--password' => 'a-long-enough-password', '--no-interaction' => true]);

        $authorize = url('/oauth/authorize?client_id=abc&response_type=code');

        // Inertia request, as sent by the sign-in page.
        $this->withSession(['url.intended' => $authorize])
            ->withHeaders(['X-Inertia' => 'true'])
            ->post('/login/password', ['email' => 'admin@example.com', 'password' => 'a-long-enough-password'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', $authorize);
    }
}

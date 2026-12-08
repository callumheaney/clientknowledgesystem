<?php

namespace Tests\Feature;

use App\Mail\LoginCodeMail;
use App\Models\LoginCode;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LoginCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_a_code_is_emailed_to_a_known_user(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'jo@acme.test']);

        $this->post('/login', ['email' => 'JO@acme.test'])->assertRedirect('/login/verify');

        Mail::assertSent(LoginCodeMail::class, fn (LoginCodeMail $mail) => $mail->hasTo('jo@acme.test') && strlen($mail->code) === 6);
        $this->assertSame(1, $user->loginCodes()->count());
    }

    public function test_unknown_emails_get_the_same_response_but_no_email(): void
    {
        Mail::fake();

        $this->post('/login', ['email' => 'nobody@example.com'])->assertRedirect('/login/verify');

        Mail::assertNothingSent();
    }

    public function test_the_correct_code_signs_the_user_in(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'jo@acme.test']);

        $this->post('/login', ['email' => 'jo@acme.test']);
        $code = Mail::sent(LoginCodeMail::class)->first()->code;

        $this->post('/login/verify', ['code' => $code])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertNotNull(LoginCode::first()->used_at);
    }

    public function test_admins_land_on_the_admin_dashboard(): void
    {
        Mail::fake();
        User::factory()->admin()->create(['email' => 'admin@example.com']);

        $this->post('/login', ['email' => 'admin@example.com']);
        $code = Mail::sent(LoginCodeMail::class)->first()->code;

        $this->post('/login/verify', ['code' => $code])->assertRedirect('/admin');
    }

    public function test_a_code_cannot_be_reused(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'jo@acme.test']);

        $this->post('/login', ['email' => 'jo@acme.test']);
        $code = Mail::sent(LoginCodeMail::class)->first()->code;
        $this->post('/login/verify', ['code' => $code]);
        $this->post('/logout');

        $this->withSession(['login.email' => 'jo@acme.test'])
            ->post('/login/verify', ['code' => $code])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_wrong_codes_are_rejected_and_lock_out_after_five_attempts(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'jo@acme.test']);

        $this->post('/login', ['email' => 'jo@acme.test']);
        $code = Mail::sent(LoginCodeMail::class)->first()->code;
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login/verify', ['code' => $wrong])->assertSessionHasErrors('code');
        }

        // Even the right code no longer works.
        $this->post('/login/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_expired_codes_are_rejected(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'jo@acme.test']);

        $this->post('/login', ['email' => 'jo@acme.test']);
        $code = Mail::sent(LoginCodeMail::class)->first()->code;

        $this->travel(16)->minutes();

        $this->post('/login/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_requesting_codes_is_rate_limited(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'jo@acme.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'jo@acme.test'])->assertSessionHasNoErrors();
        }

        $this->post('/login', ['email' => 'jo@acme.test'])->assertSessionHasErrors('email');
    }

    public function test_users_without_an_organisation_see_a_friendly_page(): void
    {
        $user = User::factory()->create(['organisation_id' => null]);

        $this->actingAs($user)->get('/')->assertOk()->assertInertia(fn ($page) => $page->component('portal/no-access'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        Organisation::query(); // ensure models boot
    }
}

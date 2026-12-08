<?php

namespace Tests\Feature;

use App\Mail\LoginCodeMail;
use App\Mail\TestMail;
use App\Models\Setting;
use App\Models\User;
use App\Support\MailSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = '11111111-2222-3333-4444-555555555555';

    public function test_only_admins_can_change_mail_settings(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)->put('/admin/settings/mail', ['postmark_enabled' => true])->assertForbidden();
    }

    public function test_postmark_settings_are_saved_with_the_token_encrypted(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put('/admin/settings/mail', [
            'postmark_enabled' => true,
            'postmark_token' => self::TOKEN,
            'postmark_stream' => 'outbound',
            'from_address' => 'support@aictechnologies.com.au',
            'from_name' => 'AIC Technologies',
        ])->assertSessionHasNoErrors();

        $this->assertNotSame(self::TOKEN, Setting::find('postmark_token')->value);
        $this->assertSame(self::TOKEN, MailSettings::get()['postmark_token']);
        $this->assertTrue(MailSettings::usingPostmark());

        // The token is never sent to the browser.
        $this->actingAs($admin)->get('/admin/settings')->assertInertia(fn ($page) => $page
            ->where('mail.has_token', true)
            ->where('mail.token_hint', '••••5555')
            ->missing('mail.postmark_token'));
    }

    public function test_a_blank_token_keeps_the_saved_one(): void
    {
        $admin = User::factory()->admin()->create();
        MailSettings::save(['postmark_enabled' => true, 'postmark_token' => self::TOKEN, 'from_address' => 'a@example.com']);

        $this->actingAs($admin)->put('/admin/settings/mail', [
            'postmark_enabled' => true,
            'postmark_token' => '',
            'from_address' => 'b@example.com',
        ])->assertSessionHasNoErrors();

        $this->assertSame(self::TOKEN, MailSettings::get()['postmark_token']);
        $this->assertSame('b@example.com', MailSettings::get()['from_address']);
    }

    public function test_postmark_needs_a_token_and_from_address(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put('/admin/settings/mail', ['postmark_enabled' => true])
            ->assertSessionHasErrors(['postmark_token', 'from_address']);
    }

    public function test_applying_the_settings_points_mail_at_postmark_smtp(): void
    {
        MailSettings::save(['postmark_enabled' => true, 'postmark_token' => self::TOKEN, 'from_address' => 'support@aictechnologies.com.au', 'from_name' => 'AIC']);
        MailSettings::apply();

        $this->assertSame('postmark_smtp', config('mail.default'));
        $this->assertSame('smtp.postmarkapp.com', config('mail.mailers.postmark_smtp.host'));
        $this->assertSame(587, config('mail.mailers.postmark_smtp.port'));
        $this->assertSame(self::TOKEN, config('mail.mailers.postmark_smtp.username'));
        $this->assertSame(self::TOKEN, config('mail.mailers.postmark_smtp.password'));
        $this->assertSame('support@aictechnologies.com.au', config('mail.from.address'));

        // Switching it off falls back to the .env mailer.
        MailSettings::save(['postmark_enabled' => false]);
        MailSettings::apply();
        $this->assertSame(config('mail.env.default'), config('mail.default'));
    }

    public function test_the_message_stream_header_is_added(): void
    {
        MailSettings::save(['postmark_enabled' => true, 'postmark_token' => self::TOKEN, 'postmark_stream' => 'login-codes', 'from_address' => 'a@example.com']);
        config(['mail.env.default' => 'array']);

        // Send through the array transport but with Postmark "on" to check the header.
        app('mail.manager')->forgetMailers();
        config(['mail.default' => 'array']);
        Mail::mailer('array')->to('x@example.com')->send(new TestMail('test'));

        $message = app('mailer')->getSymfonyTransport()->messages()->first();
        $this->assertSame('login-codes', $message->getOriginalMessage()->getHeaders()->get('X-PM-Message-Stream')?->getBodyAsString());
    }

    public function test_admins_can_send_a_test_email(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/settings/mail/test', ['to' => 'me@example.com'])->assertSessionHasNoErrors();

        Mail::assertSent(TestMail::class, fn ($mail) => $mail->hasTo('me@example.com'));
    }

    public function test_login_codes_still_send_with_postmark_settings_saved(): void
    {
        Mail::fake();
        MailSettings::save(['postmark_enabled' => true, 'postmark_token' => self::TOKEN, 'from_address' => 'a@example.com']);
        User::factory()->create(['email' => 'jo@acme.test']);

        $this->post('/login', ['email' => 'jo@acme.test']);

        Mail::assertSent(LoginCodeMail::class);
    }
}

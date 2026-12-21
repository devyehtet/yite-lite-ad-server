<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use App\Models\ContactRecipient;
use App\Models\Setting;
use App\Models\User;
use App\Support\AdminAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_save_recaptcha_and_receive_mails(): void
    {
        $this->owner()->put('/admin/settings/recaptcha', [
            'recaptcha_site_key' => 'site-key',
            'recaptcha_secret' => 'secret-key',
        ])->assertRedirect();

        $this->owner()->post('/admin/settings/recipients', ['email' => 'Mail1@Example.com'])->assertRedirect();
        $this->owner()->post('/admin/settings/recipients', ['email' => 'mail2@example.com'])->assertRedirect();

        $this->assertSame('site-key', Setting::recaptchaSiteKey());
        $this->assertSame('secret-key', Setting::recaptchaSecret());
        $this->assertEqualsCanonicalizing(['mail1@example.com', 'mail2@example.com'], ContactRecipient::pluck('email')->all());
        $this->owner()->get('/admin/settings')->assertOk()->assertSee('mail1@example.com')->assertSee('mail2@example.com')->assertSee('Resend');
    }

    public function test_owner_can_save_the_resend_api_key(): void
    {
        $this->owner()->put('/admin/settings/resend', [
            'resend_api_key' => 're_test_key',
            'mail_from' => 'noreply@yitelite.net',
        ])->assertRedirect();

        $this->assertSame('re_test_key', Setting::resendApiKey());
        $this->assertSame('noreply@yitelite.net', Setting::mailFrom());
        $this->owner()->put('/admin/settings/resend', [
            'mail_from' => 'hello@yitelite.net',
        ])->assertRedirect();
        $this->assertSame('re_test_key', Setting::resendApiKey());
        $this->assertSame('hello@yitelite.net', Setting::mailFrom());
        $this->owner()->get('/admin/settings')->assertOk()->assertDontSee('re_test_key');
    }

    public function test_staff_cannot_open_settings(): void
    {
        $user = User::create(['name' => 'Ko Win', 'email' => 'win@example.com', 'password' => 'a-long-password', 'role' => 'staff']);
        $this->withSession([AdminAuth::KEY => AdminAuth::session($user)])->get('/admin/settings')->assertForbidden();
    }

    public function test_contact_form_sends_mail_to_every_listed_address(): void
    {
        Mail::fake();
        Http::fake(['https://www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);
        Setting::saveRecaptcha('site-key', 'secret-key');
        Setting::saveResend('re_test_key', 'noreply@yitelite.net');
        ContactRecipient::create(['email' => 'mail1@example.com']);
        ContactRecipient::create(['email' => 'mail2@example.com']);

        $this->postJson('/api/contact', [
            'name' => 'May',
            'email' => 'may@example.com',
            'message' => 'Please add a new font.',
            'g-recaptcha-response' => 'token',
            'lang' => 'en',
        ])->assertOk()->assertJson(['saved' => true]);

        Mail::assertSent(ContactMessage::class, function (ContactMessage $mail) {
            return $mail->hasTo('mail1@example.com')
                && $mail->hasTo('mail2@example.com')
                && $mail->hasReplyTo('may@example.com')
                && $mail->name === 'May'
                && $mail->body === 'Please add a new font.';
        });
    }

    public function test_contact_form_rejects_a_failed_recaptcha(): void
    {
        Mail::fake();
        Http::fake(['https://www.google.com/recaptcha/api/siteverify' => Http::response(['success' => false])]);
        Setting::saveRecaptcha('site-key', 'secret-key');
        ContactRecipient::create(['email' => 'mail1@example.com']);

        $this->postJson('/api/contact', [
            'name' => 'May',
            'email' => 'may@example.com',
            'message' => 'Please add a new font.',
            'g-recaptcha-response' => 'bad-token',
            'lang' => 'en',
        ])->assertStatus(422);

        Mail::assertNothingSent();
    }

    private function owner(): static
    {
        return $this->withSession([AdminAuth::KEY => AdminAuth::session()]);
    }
}

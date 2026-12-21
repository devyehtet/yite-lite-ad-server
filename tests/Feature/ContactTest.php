<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactTest extends TestCase
{
    public function test_contact_form_sends_mail_when_the_captcha_matches(): void
    {
        Mail::fake();
        config(['app.contact_to' => 'inbox@example.com']);

        $this->get('/contact/captcha')->assertOk()->assertHeader('Content-Type', 'image/png');
        $answer = (string) session('contact_captcha');

        $this->postJson('/api/contact', [
            'name' => 'May',
            'email' => 'may@example.com',
            'message' => 'Please add a new font.',
            'captcha' => $answer,
            'lang' => 'en',
        ])->assertOk()->assertJson(['saved' => true]);

        Mail::assertSent(ContactMessage::class, function (ContactMessage $mail) {
            return $mail->hasTo('inbox@example.com')
                && $mail->hasReplyTo('may@example.com')
                && $mail->name === 'May'
                && $mail->body === 'Please add a new font.';
        });
    }

    public function test_contact_form_rejects_a_wrong_captcha(): void
    {
        Mail::fake();
        config(['app.contact_to' => 'inbox@example.com']);

        $this->get('/contact/captcha')->assertOk();

        $this->postJson('/api/contact', [
            'name' => 'May',
            'email' => 'may@example.com',
            'message' => 'Please add a new font.',
            'captcha' => '0',
            'lang' => 'en',
        ])->assertStatus(422);

        Mail::assertNothingSent();
    }
}

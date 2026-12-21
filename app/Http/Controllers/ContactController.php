<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessage;
use App\Models\ContactRecipient;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class ContactController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254'],
            'message' => ['required', 'string', 'max:3000'],
            'g-recaptcha-response' => ['required', 'string', 'max:4000'],
            'lang' => ['nullable', 'in:my,en'],
        ]);

        $this->assertRecaptcha($request, $data['g-recaptcha-response']);

        $recipients = ContactRecipient::query()->orderBy('id')->pluck('email')->all();
        abort_if($recipients === [], 500);

        Mail::to($recipients)->send(new ContactMessage(
            $data['name'],
            $data['email'],
            $data['message'],
            $data['lang'] ?? 'my',
        ));

        return response()->json(['saved' => true]);
    }

    private function assertRecaptcha(Request $request, string $token): void
    {
        $secret = Setting::recaptchaSecret();
        if ($secret === '' || Setting::recaptchaSiteKey() === '') {
            throw ValidationException::withMessages([
                'g-recaptcha-response' => 'reCAPTCHA is not configured.',
            ]);
        }

        $ok = Http::asForm()->timeout(8)->post('https://www.google.com/recaptcha/api/siteverify', [
            'secret' => $secret,
            'response' => $token,
            'remoteip' => $request->ip(),
        ])->json('success');

        if ($ok !== true) {
            throw ValidationException::withMessages([
                'g-recaptcha-response' => 'reCAPTCHA failed.',
            ]);
        }
    }
}

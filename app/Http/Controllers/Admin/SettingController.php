<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactRecipient;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        return view('admin.settings.index', [
            'siteKey' => Setting::recaptchaSiteKey(),
            'hasSecret' => Setting::recaptchaSecret() !== '',
            'hasResendKey' => Setting::resendApiKey() !== '',
            'mailFrom' => Setting::mailFrom(),
            'recipients' => ContactRecipient::orderBy('email')->get(),
        ]);
    }

    public function updateResend(Request $request)
    {
        $apiKey = trim((string) $request->input('resend_api_key'));
        $request->merge([
            'resend_api_key' => $apiKey === '' ? null : $apiKey,
            'mail_from' => mb_strtolower(trim((string) $request->input('mail_from'))),
        ]);
        $data = $request->validate([
            'resend_api_key' => [Setting::resendApiKey() === '' ? 'required' : 'nullable', 'string', 'max:200', 'starts_with:re_'],
            'mail_from' => ['required', 'email', 'max:254'],
        ]);

        Setting::saveResend($data['resend_api_key'] ?? null, $data['mail_from']);

        return back()->with('status', 'Resend saved · Resend သိမ်းပြီးပါပြီ');
    }

    public function updateRecaptcha(Request $request)
    {
        $data = $request->validate([
            'recaptcha_site_key' => ['required', 'string', 'max:200'],
            'recaptcha_secret' => [Setting::recaptchaSecret() === '' ? 'required' : 'nullable', 'string', 'max:200'],
        ]);

        Setting::saveRecaptcha(trim($data['recaptcha_site_key']), isset($data['recaptcha_secret']) ? trim((string) $data['recaptcha_secret']) : null);

        return back()->with('status', 'reCAPTCHA saved · reCAPTCHA သိမ်းပြီးပါပြီ');
    }

    public function storeRecipient(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254', 'unique:contact_recipients,email'],
        ]);
        ContactRecipient::create($data);

        return back()->with('status', 'Mail added · မေးလ် ထည့်ပြီးပါပြီ');
    }

    public function destroyRecipient(ContactRecipient $recipient)
    {
        $recipient->delete();

        return back()->with('status', 'Mail removed · မေးလ် ဖယ်ပြီးပါပြီ');
    }
}

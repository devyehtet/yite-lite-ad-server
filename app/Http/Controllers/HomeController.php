<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Vite;

class HomeController extends Controller
{
    public function index(): Response
    {
        $html = $this->landing('yitelite.html');
        $nonce = e(Vite::cspNonce());
        $token = e(csrf_token());
        $siteKey = e(Setting::recaptchaSiteKey());

        $html = preg_replace('/<script>/', '<script nonce="'.$nonce.'">', $html, 1);
        $html = str_replace('href="https://yitelite.net/privacy"', 'href="/privacy"', $html);
        $html = str_replace(
            '</head>',
            '<style>#contact .g-recaptcha{margin:8px 0 18px}</style></head>',
            $html
        );

        $widget = $siteKey !== ''
            ? '<div class="g-recaptcha" data-sitekey="'.$siteKey.'"></div>'
            : '<p data-en="The contact form is not ready yet.">ဆက်သွယ်ရန် ဖောင် အဆင်သင့် မဖြစ်သေးပါ။</p>';

        $html = str_replace(
            '<button class="cta" data-en="Send message">စာပို့ရန်</button>',
            $widget.'<button class="cta" data-en="Send message">စာပို့ရန်</button>',
            $html
        );
        $html = str_replace(
            "headers:{'Content-Type':'application/json'}",
            "headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'{$token}'}",
            $html
        );
        $html = str_replace(
            "finally{btn.disabled=false}};",
            "finally{btn.disabled=false;if(window.grecaptcha)grecaptcha.reset()}};",
            $html
        );

        if ($siteKey !== '') {
            $html = str_replace(
                '</body>',
                '<script nonce="'.$nonce.'" src="https://www.google.com/recaptcha/api.js" async defer></script></body>',
                $html
            );
        }

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    public function thanks(): Response
    {
        $html = $this->landing('thank-you.html');
        $nonce = e(Vite::cspNonce());
        $html = preg_replace('/<script>/', '<script nonce="'.$nonce.'">', $html, 1);
        $html = str_replace('href="https://yitelite.net/"', 'href="/"', $html);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    private function landing(string $file): string
    {
        $html = file_get_contents(resource_path('landing/'.$file));
        abort_unless(is_string($html) && $html !== '', 500);

        return $html;
    }
}

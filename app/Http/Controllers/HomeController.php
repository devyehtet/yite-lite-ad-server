<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Vite;

class HomeController extends Controller
{
    public function index(): Response
    {
        $html = $this->landing('yitelite.html');
        $nonce = e(Vite::cspNonce());
        $token = e(csrf_token());

        $html = preg_replace('/<script>/', '<script nonce="'.$nonce.'">', $html, 1);
        $html = str_replace('href="https://yitelite.net/privacy"', 'href="/privacy"', $html);
        $html = str_replace(
            '</head>',
            '<style>#contact .captcha img{display:block;width:160px;height:48px;margin:8px 0;border-radius:12px;background:#fff;cursor:pointer}#contact .captcha input{max-width:160px}</style></head>',
            $html
        );
        $html = str_replace(
            '<button class="cta" data-en="Send message">စာပို့ရန်</button>',
            '<label class="captcha"><span data-en="Type the answer">ပုံထဲက အဖြေ ရိုက်ပါ</span><img id="captcha" src="/contact/captcha" alt="Captcha" width="160" height="48"><input name="captcha" inputmode="numeric" autocomplete="off" required maxlength="3"></label><button class="cta" data-en="Send message">စာပို့ရန်</button>',
            $html
        );
        $html = str_replace(
            "headers:{'Content-Type':'application/json'}",
            "headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'{$token}'}",
            $html
        );
        $html = str_replace(
            "finally{btn.disabled=false}};",
            "finally{btn.disabled=false;let c=document.getElementById('captcha');if(c)c.src='/contact/captcha?'+Date.now()}};",
            $html
        );
        $html = str_replace(
            '</body>',
            '<script nonce="'.$nonce.'">document.getElementById("captcha")?.addEventListener("click",()=>{document.getElementById("captcha").src="/contact/captcha?"+Date.now()});</script></body>',
            $html
        );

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

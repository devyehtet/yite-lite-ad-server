<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Vite;

class HomeController extends Controller
{
    public function index(): Response
    {
        $html = file_get_contents(resource_path('landing/yitelite.html'));
        abort_unless(is_string($html) && $html !== '', 500);

        $nonce = e(Vite::cspNonce());
        $html = preg_replace('/<script>/', '<script nonce="'.$nonce.'">', $html, 1);
        $html = str_replace('href="https://yitelite.net/privacy"', 'href="/privacy"', $html);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }
}

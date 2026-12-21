<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class ContactController extends Controller
{
    public function captcha(Request $request): Response
    {
        $left = random_int(2, 9);
        $right = random_int(1, 9);
        $request->session()->put('contact_captcha', (string) ($left + $right));

        $image = imagecreatetruecolor(160, 48);
        $background = imagecolorallocate($image, 255, 252, 251);
        $ink = imagecolorallocate($image, 35, 38, 50);
        $noise = imagecolorallocate($image, 255, 180, 186);
        imagefilledrectangle($image, 0, 0, 160, 48, $background);
        for ($i = 0; $i < 18; $i++) {
            imageline($image, random_int(0, 160), random_int(0, 48), random_int(0, 160), random_int(0, 48), $noise);
        }
        imagestring($image, 5, 28, 16, $left.' + '.$right.' = ?', $ink);

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254'],
            'message' => ['required', 'string', 'max:3000'],
            'captcha' => ['required', 'string', 'max:3'],
            'lang' => ['nullable', 'in:my,en'],
        ]);

        $expected = (string) $request->session()->pull('contact_captcha', '');
        if ($expected === '' || ! hash_equals($expected, trim($data['captcha']))) {
            throw ValidationException::withMessages([
                'captcha' => 'Captcha does not match.',
            ]);
        }

        $to = (string) (config('app.contact_to') ?: config('app.support_email') ?: config('mail.from.address'));
        abort_unless(filter_var($to, FILTER_VALIDATE_EMAIL), 500);

        Mail::to($to)->send(new ContactMessage(
            $data['name'],
            $data['email'],
            $data['message'],
            $data['lang'] ?? 'my',
        ));

        return response()->json(['saved' => true]);
    }
}

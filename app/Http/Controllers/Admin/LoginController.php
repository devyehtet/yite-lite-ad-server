<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LoginController extends Controller
{
    public function show()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['nullable', 'string', 'max:200'],
            'password' => ['required', 'string', 'max:200'],
        ]);
        $email = trim((string) ($data['email'] ?? ''));

        if ($email !== '') {
            $user = AdminAuth::attempt($email, $data['password']);
            if (! $user) {
                Log::warning('Staff login failed');

                return back()->withInput(['email' => $email])->withErrors(['password' => 'Wrong email or password · အီးမေးလ် သို့ စကားဝှက် မှားနေပါတယ်']);
            }
            AdminAuth::login($request, $user);
        } elseif (AdminAuth::check($data['password'])) {
            AdminAuth::login($request);
        } else {
            Log::warning('Admin login failed');

            return back()->withErrors(['password' => 'Wrong password · စကားဝှက် မှားနေပါတယ်']);
        }

        return redirect()->route('admin.ads.index');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}

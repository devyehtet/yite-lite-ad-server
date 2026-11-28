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
        $data = $request->validate(['password' => ['required', 'string', 'max:200']]);

        if (! AdminAuth::check($data['password'])) {
            Log::warning('Admin login failed');

            return back()->withErrors(['password' => 'Wrong password · စကားဝှက် မှားနေပါတယ်']);
        }
        AdminAuth::login($request);

        return redirect()->route('admin.ads.index');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}

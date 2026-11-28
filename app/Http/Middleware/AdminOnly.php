<?php

namespace App\Http\Middleware;

use App\Support\AdminAuth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! AdminAuth::valid($request)) {
            $request->session()->forget('yitelite_admin');

            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}

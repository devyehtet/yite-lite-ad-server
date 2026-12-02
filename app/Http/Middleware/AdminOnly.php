<?php

namespace App\Http\Middleware;

use App\Support\AdminAuth;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class AdminOnly
{
    public function handle(Request $request, Closure $next, string $level = 'staff'): Response
    {
        $user = AdminAuth::user($request);
        if ($user === false) {
            $request->session()->forget(AdminAuth::KEY);

            return redirect()->route('admin.login');
        }
        $owner = $user === null || $user->isOwner();
        abort_if($level === 'owner' && ! $owner, 403);

        View::share('me', ['name' => $user?->name ?? 'Owner', 'role' => $owner ? 'Owner' : 'Staff', 'owner' => $owner]);

        return $next($request);
    }
}

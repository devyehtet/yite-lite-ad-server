<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

final class AdminAuth
{
    private const KEY = 'yitelite_admin';
    private const HOURS = 12;

    public static function check(string $password): bool
    {
        $hash = (string) config('app.admin_password_hash');
        if ($hash !== '') {
            return Hash::check($password, $hash);
        }

        $plain = (string) config('app.admin_password');

        return ! app()->isProduction() && $plain !== '' && hash_equals($plain, $password);
    }

    public static function login(Request $request): void
    {
        $request->session()->regenerate();
        $request->session()->put(self::KEY, self::session());
    }

    public static function valid(Request $request): bool
    {
        $saved = $request->session()->get(self::KEY);

        return is_array($saved)
            && hash_equals(self::fingerprint(), (string) ($saved['key'] ?? ''))
            && (int) ($saved['until'] ?? 0) > now()->timestamp;
    }

    public static function session(): array
    {
        return ['key' => self::fingerprint(), 'until' => now()->addHours(self::HOURS)->timestamp];
    }

    private static function fingerprint(): string
    {
        $secret = config('app.admin_password_hash') ?: config('app.admin_password');

        return hash_hmac('sha256', (string) $secret, (string) config('app.key'));
    }
}

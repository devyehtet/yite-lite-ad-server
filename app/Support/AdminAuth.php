<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

final class AdminAuth
{
    public const KEY = 'yitelite_admin';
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

    public static function attempt(string $email, string $password): ?User
    {
        $user = User::where('email', mb_strtolower(trim($email)))->first();
        if ($user && $user->active && Hash::check($password, $user->password)) {
            return $user;
        }
        Hash::check($password, '$2y$12$'.str_repeat('a', 53));

        return null;
    }

    public static function login(Request $request, ?User $user = null): void
    {
        $request->session()->regenerate();
        $request->session()->put(self::KEY, self::session($user));
    }

    public static function valid(Request $request): bool
    {
        return self::user($request) !== false;
    }

    /** The signed-in staff member, null for the owner key, or false when nobody valid is signed in. */
    public static function user(Request $request): User|null|false
    {
        $saved = $request->session()->get(self::KEY);
        if (! is_array($saved) || (int) ($saved['until'] ?? 0) <= now()->timestamp) {
            return false;
        }
        $user = null;
        if (! empty($saved['user'])) {
            $user = User::find((int) $saved['user']);
            if (! $user || ! $user->active) return false;
        }

        return hash_equals(self::fingerprint($user), (string) ($saved['key'] ?? '')) ? $user : false;
    }

    public static function isOwner(Request $request): bool
    {
        $user = self::user($request);

        return $user === null || ($user instanceof User && $user->isOwner());
    }

    public static function session(?User $user = null): array
    {
        return [
            'key' => self::fingerprint($user),
            'until' => now()->addHours(self::HOURS)->timestamp,
            'user' => $user?->id,
        ];
    }

    private static function fingerprint(?User $user): string
    {
        $secret = $user
            ? 'user:'.$user->id.':'.$user->password.':'.$user->role
            : (config('app.admin_password_hash') ?: config('app.admin_password'));

        return hash_hmac('sha256', (string) $secret, (string) config('app.key'));
    }
}

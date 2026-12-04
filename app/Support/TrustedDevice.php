<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Perangkat tepercaya MFA: cookie terenkripsi berisi HMAC dari id user + secret
 * MFA-nya. Menonaktifkan/mengaktifkan ulang MFA mengganti secret, sehingga
 * semua perangkat tepercaya otomatis tidak berlaku lagi.
 */
class TrustedDevice
{
    public const COOKIE = 'mfa_device';

    public const DAYS = 30;

    public static function isTrusted(Request $request, User $user): bool
    {
        $cookie = $request->cookie(self::COOKIE);

        return is_string($cookie) && hash_equals(self::token($user), $cookie);
    }

    public static function remember(User $user): void
    {
        Cookie::queue(Cookie::make(
            self::COOKIE,
            self::token($user),
            self::DAYS * 24 * 60,
            null,
            null,
            config('session.secure'),
            true,
            false,
            'lax',
        ));
    }

    private static function token(User $user): string
    {
        return hash_hmac('sha256', $user->getKey().'|'.$user->two_factor_secret, (string) config('app.key'));
    }
}

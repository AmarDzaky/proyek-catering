<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pisahkan area admin dan pelanggan. Pengguna dengan peran lain dialihkan ke
 * halaman utamanya sendiri, bukan diberi 403, supaya tautan lama tetap berguna.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if ($user && $user->role !== $role) {
            return redirect($user->homePath());
        }

        return $next($request);
    }
}

<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Di belakang proxy Vercel: hormati X-Forwarded-Proto supaya
        // url()/asset() menghasilkan https (tanpa ini CSS/gambar
        // terblokir browser sebagai mixed content).
        $middleware->trustProxies(at: '*');
        // Global (bukan hanya grup web) supaya 404/419/500 ikut membawa header
        // keamanan; middleware grup berjalan setelah exception, jadi halaman
        // error tidak pernah sampai ke sana.
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->alias(['peran' => \App\Http\Middleware\EnsureRole::class]);

        // Pengguna yang sudah masuk dan membuka /login atau /daftar dikirim ke halaman perannya.
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->homePath() ?? '/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

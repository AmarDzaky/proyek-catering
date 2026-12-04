<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Pagination custom (compact, responsif) menggantikan default Tailwind.
        Paginator::defaultView('pagination.custom');

        // Email sistem dalam bahasa Indonesia (bawaan Laravel berbahasa Inggris).
        VerifyEmail::toMailUsing(fn ($notifiable, string $url) => (new MailMessage)
            ->subject('Verifikasi email CateringKu')
            ->greeting("Halo, {$notifiable->name}!")
            ->line('Terima kasih sudah mendaftar. Klik tombol di bawah untuk memastikan email ini milik Anda. Setelah itu Anda bisa memesan.')
            ->action('Verifikasi email', $url)
            ->line('Tautan berlaku 60 menit. Jika Anda tidak merasa mendaftar, abaikan email ini.')
            ->salutation('Salam, CateringKu'));

        ResetPassword::toMailUsing(fn ($notifiable, string $token) => (new MailMessage)
            ->subject('Atur ulang password CateringKu')
            ->greeting("Halo, {$notifiable->name}!")
            ->line('Kami menerima permintaan untuk mengatur ulang password akun Anda.')
            ->action('Atur ulang password', url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false)))
            ->line('Tautan berlaku '.config('auth.passwords.users.expire').' menit. Jika Anda tidak memintanya, abaikan email ini; password Anda tidak berubah.')
            ->salutation('Salam, CateringKu'));

        // Anti brute-force login: batasi per kombinasi identifier+IP dan per IP.
        RateLimiter::for('login', function (Request $request) {
            $identifier = Str::lower(\App\Support\Scalar::str($request->input('email')));

            return [
                Limit::perMinute(5)->by($identifier.'|'.$request->ip()),
                Limit::perMinute(30)->by($request->ip()),
            ];
        });

        // Pendaftaran akun: cegah pembuatan akun massal.
        RateLimiter::for('daftar', function (Request $request) {
            return [
                Limit::perMinute(5)->by($request->ip()),
                Limit::perDay(30)->by($request->ip()),
            ];
        });

        // Pesan lewat akun pelanggan: cegah banjir pesanan palsu / pengurasan database.
        RateLimiter::for('pesan-publik', function (Request $request) {
            return [
                Limit::perMinute(6)->by($request->ip()),
                Limit::perDay(60)->by($request->ip()),
            ];
        });
    }
}

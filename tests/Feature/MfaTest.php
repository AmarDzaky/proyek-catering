<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\TrustedDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class MfaTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXP';

    private function userDenganMfa(bool $terkonfirmasi = true): User
    {
        return User::factory()->create([
            'two_factor_secret' => encrypt(self::SECRET),
            'two_factor_recovery_codes' => encrypt(json_encode(['pulih-satu', 'pulih-dua'])),
            'two_factor_confirmed_at' => $terkonfirmasi ? now() : null,
        ]);
    }

    private function kodeValid(): string
    {
        return app(Google2FA::class)->getCurrentOtp(self::SECRET);
    }

    private function login(User $user)
    {
        return $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    }

    public function test_halaman_keamanan_butuh_login(): void
    {
        $this->get('/keamanan')->assertRedirect('/login');
    }

    public function test_user_bisa_membuka_halaman_keamanan(): void
    {
        $this->actingAs(User::factory()->create())->get('/keamanan')
            ->assertOk()->assertSee('Aktifkan MFA');
    }

    public function test_mengaktifkan_mfa_butuh_konfirmasi_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/user/two-factor-authentication')
            ->assertRedirect('/user/confirm-password');

        $this->assertNull($user->fresh()->two_factor_secret);
    }

    public function test_alur_aktivasi_mfa_sampai_terkonfirmasi(): void
    {
        $user = User::factory()->create();
        $sesi = ['auth.password_confirmed_at' => time()];

        $this->actingAs($user)->withSession($sesi)->post('/user/two-factor-authentication');
        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_confirmed_at);

        $this->actingAs($user)->get('/keamanan')->assertOk()->assertSee('<svg', false);

        $secret = decrypt($user->two_factor_secret);
        $this->actingAs($user)->withSession($sesi)
            ->post('/user/confirmed-two-factor-authentication', ['code' => app(Google2FA::class)->getCurrentOtp($secret)]);

        $this->assertNotNull($user->fresh()->two_factor_confirmed_at);
    }

    public function test_kode_konfirmasi_salah_tidak_mengaktifkan_mfa(): void
    {
        $user = User::factory()->create();
        $sesi = ['auth.password_confirmed_at' => time()];

        $this->actingAs($user)->withSession($sesi)->post('/user/two-factor-authentication');
        $this->actingAs($user)->withSession($sesi)
            ->post('/user/confirmed-two-factor-authentication', ['code' => '000000'])
            ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');

        $this->assertNull($user->fresh()->two_factor_confirmed_at);
    }

    public function test_login_dengan_mfa_diarahkan_ke_tantangan(): void
    {
        $user = $this->userDenganMfa();

        $this->login($user)->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/two-factor-challenge')->assertOk()->assertSee('Verifikasi dua langkah');
    }

    public function test_kode_otp_valid_menyelesaikan_login(): void
    {
        $user = $this->userDenganMfa();

        $this->login($user);
        $this->post('/two-factor-challenge', ['code' => $this->kodeValid()])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_kode_otp_salah_ditolak(): void
    {
        $user = $this->userDenganMfa();

        $this->login($user);
        $this->post('/two-factor-challenge', ['code' => '000000'])->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_kode_pemulihan_bisa_dipakai_sekali(): void
    {
        $user = $this->userDenganMfa();

        $this->login($user);
        $this->post('/two-factor-challenge', ['recovery_code' => 'pulih-satu'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->login($user);
        $this->post('/two-factor-challenge', ['recovery_code' => 'pulih-satu'])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_mfa_belum_terkonfirmasi_tidak_memblokir_login(): void
    {
        $user = $this->userDenganMfa(terkonfirmasi: false);

        $this->login($user)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_ingat_perangkat_melewati_tantangan_berikutnya(): void
    {
        $user = $this->userDenganMfa();

        $this->login($user);
        $respons = $this->post('/two-factor-challenge', ['code' => $this->kodeValid(), 'remember_device' => '1']);
        $cookie = $respons->getCookie(TrustedDevice::COOKIE);
        $this->assertNotNull($cookie);

        $this->post('/logout');
        $this->withCookie(TrustedDevice::COOKIE, $cookie->getValue())
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_tanpa_ingat_perangkat_tidak_ada_cookie(): void
    {
        $user = $this->userDenganMfa();

        $this->login($user);
        $respons = $this->post('/two-factor-challenge', ['code' => $this->kodeValid()]);

        $this->assertNull($respons->getCookie(TrustedDevice::COOKIE));
    }

    public function test_cookie_perangkat_milik_user_lain_ditolak(): void
    {
        $user = $this->userDenganMfa();

        $this->withCookie(TrustedDevice::COOKIE, 'palsu')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
    }

    public function test_menonaktifkan_mfa_butuh_password_dan_membatalkan_perangkat_tepercaya(): void
    {
        $user = $this->userDenganMfa();
        $token = hash_hmac('sha256', $user->getKey().'|'.$user->two_factor_secret, (string) config('app.key'));

        $this->actingAs($user)->delete('/user/two-factor-authentication')
            ->assertRedirect('/user/confirm-password');
        $this->assertNotNull($user->fresh()->two_factor_secret);

        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
            ->delete('/user/two-factor-authentication');
        $this->assertNull($user->fresh()->two_factor_secret);

        // Perangkat yang dulu tepercaya tidak lagi melewati tantangan setelah MFA diaktifkan ulang.
        $user->forceFill([
            'two_factor_secret' => encrypt(self::SECRET),
            'two_factor_recovery_codes' => encrypt(json_encode([])),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->post('/logout');
        $this->withCookie(TrustedDevice::COOKIE, $token)
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/two-factor-challenge');
    }
}

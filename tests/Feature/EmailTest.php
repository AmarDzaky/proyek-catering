<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Verifikasi email dan lupa password untuk pelanggan.
 */
class EmailTest extends TestCase
{
    use RefreshDatabase;

    private function belumVerifikasi(array $attr = []): User
    {
        return User::factory()->pelanggan()->unverified()->create($attr);
    }

    private function payloadPesan(): array
    {
        $menu = Menu::factory()->create();

        return [
            'nama_pemesan' => 'Budi',
            'no_hp' => '081234567890',
            'alamat_kirim' => 'Jl. Merdeka 1',
            'tanggal_kirim' => now()->addDays(2)->toDateString(),
            'items' => [['menu_id' => $menu->id, 'jumlah' => 1]],
        ];
    }

    public function test_registration_sends_verification_email(): void
    {
        Notification::fake();

        $this->post('/daftar', [
            'name' => 'Siti', 'email' => 'siti@example.test',
            'password' => 'rahasia-banget', 'password_confirmation' => 'rahasia-banget',
            'no_hp' => '081234567890', 'alamat' => 'Jl. Melati 5',
        ])->assertRedirect('/email/verify');

        $user = User::where('email', 'siti@example.test')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_survives_smtp_failure(): void
    {
        // Pengiriman gagal tidak boleh membuat pendaftaran 500.
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

        $this->post('/daftar', [
            'name' => 'Siti', 'email' => 'siti@example.test',
            'password' => 'rahasia-banget', 'password_confirmation' => 'rahasia-banget',
            'no_hp' => '081234567890', 'alamat' => 'Jl. Melati 5',
        ])->assertRedirect('/email/verify');

        $this->assertDatabaseHas('users', ['email' => 'siti@example.test']);
    }

    public function test_unverified_customer_cannot_order(): void
    {
        $this->actingAs($this->belumVerifikasi())
            ->post('/pesan', $this->payloadPesan())
            ->assertRedirect('/email/verify');

        $this->assertSame(0, Pesanan::count());
    }

    public function test_unverified_customer_sees_verification_prompt_instead_of_form(): void
    {
        $html = $this->actingAs($this->belumVerifikasi())->get('/')->assertOk()
            ->assertSee('Verifikasi email Anda untuk memesan')
            ->getContent();

        $this->assertStringNotContainsString('id="formPesanan"', $html);
        $this->assertStringNotContainsString('add-menu', $html);
    }

    public function test_unverified_customer_can_still_open_profile_and_history(): void
    {
        $this->actingAs($this->belumVerifikasi());

        $this->get('/riwayat')->assertOk();
        $this->get('/profil')->assertOk();
        $this->get('/email/verify')->assertOk()->assertSee('Verifikasi email Anda');
    }

    public function test_verification_link_verifies_and_allows_ordering(): void
    {
        $user = $this->belumVerifikasi();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id, 'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->post('/pesan', $this->payloadPesan())->assertRedirect('/pesan/terima-kasih');
    }

    public function test_verification_link_with_wrong_hash_is_rejected(): void
    {
        $user = $this->belumVerifikasi();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id, 'hash' => sha1('lain@example.test'),
        ]);

        $this->actingAs($user)->get($url)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_email_can_be_resent(): void
    {
        Notification::fake();
        $user = $this->belumVerifikasi();

        $this->actingAs($user)->post('/email/verification-notification')->assertRedirect();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_changing_email_requires_verification_again(): void
    {
        Notification::fake();
        $user = User::factory()->pelanggan()->create();

        $this->actingAs($user)->put('/profil', [
            'name' => $user->name, 'email' => 'baru@example.test',
            'no_hp' => '081234567890', 'alamat' => 'Jl. Melati 5',
        ])->assertRedirect('/email/verify');

        $user->refresh();
        $this->assertSame('baru@example.test', $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_saving_profile_without_email_change_keeps_verification(): void
    {
        $user = User::factory()->pelanggan()->create();

        $this->actingAs($user)->put('/profil', [
            'name' => 'Nama Lain', 'email' => $user->email,
            'no_hp' => '081234567890', 'alamat' => 'Jl. Melati 5',
        ])->assertRedirect('/profil');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_admin_does_not_need_verified_email(): void
    {
        $admin = User::factory()->unverified()->create(['email' => 'admin']);

        $this->actingAs($admin)->get('/dashboard')->assertOk();
    }

    public function test_forgot_password_page_and_link_from_login(): void
    {
        $this->get('/login')->assertOk()->assertSee('Lupa password?');
        $this->get('/forgot-password')->assertOk()->assertSee('Lupa password?');
    }

    public function test_reset_link_is_emailed_in_indonesian(): void
    {
        Notification::fake();
        $user = User::factory()->pelanggan()->create(['email' => 'siti@example.test']);

        $this->post('/forgot-password', ['email' => 'siti@example.test'])->assertRedirect();

        Notification::assertSentTo($user, ResetPassword::class, function ($notif) use ($user) {
            $mail = $notif->toMail($user);

            return $mail->subject === 'Atur ulang password CateringKu'
                && str_contains($mail->actionUrl, '/reset-password/'.$notif->token)
                && str_contains($mail->actionUrl, 'email=siti%40example.test');
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->pelanggan()->create(['password' => bcrypt('lama-lama-1')]);
        $token = Password::createToken($user);

        $this->get("/reset-password/{$token}?email=".urlencode($user->email))->assertOk()->assertSee('Buat password baru');

        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'baru-baru-1', 'password_confirmation' => 'baru-baru-1',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('baru-baru-1', $user->fresh()->password));
    }

    public function test_reset_rejects_bad_token_and_short_password(): void
    {
        $user = User::factory()->pelanggan()->create(['password' => bcrypt('lama-lama-1')]);

        $this->post('/reset-password', [
            'token' => 'salah', 'email' => $user->email,
            'password' => 'baru-baru-1', 'password_confirmation' => 'baru-baru-1',
        ])->assertSessionHasErrors('email');

        $token = Password::createToken($user);
        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'pendek', 'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('lama-lama-1', $user->fresh()->password));
    }

    public function test_login_is_case_insensitive_for_email(): void
    {
        User::factory()->pelanggan()->create(['email' => 'siti@example.test', 'password' => bcrypt('password')]);

        $this->post('/login', ['email' => 'Siti@Example.TEST', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticated();
    }
}

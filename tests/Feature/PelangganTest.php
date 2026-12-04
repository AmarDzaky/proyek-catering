<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Akun pelanggan: pendaftaran, pemisahan admin/pelanggan, riwayat, dan profil.
 */
class PelangganTest extends TestCase
{
    use RefreshDatabase;

    private function dataDaftar(array $override = []): array
    {
        return array_merge([
            'name' => 'Siti Aminah',
            'email' => 'Siti@Example.test',
            'password' => 'rahasia-banget',
            'password_confirmation' => 'rahasia-banget',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Melati No. 5',
        ], $override);
    }

    public function test_guest_can_open_register_page(): void
    {
        $this->get('/daftar')->assertOk()->assertSee('Buat akun pelanggan');
    }

    public function test_registration_creates_customer_logs_in_and_goes_to_home(): void
    {
        $this->post('/daftar', $this->dataDaftar())->assertRedirect('/email/verify');

        $user = User::where('email', 'siti@example.test')->firstOrFail();
        $this->assertSame('pelanggan', $user->role);
        $this->assertSame('081234567890', $user->no_hp);
        $this->assertSame('Jl. Melati No. 5', $user->alamat);
        $this->assertTrue(Hash::check('rahasia-banget', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_cannot_set_role_to_admin(): void
    {
        $this->post('/daftar', $this->dataDaftar(['role' => 'admin']))->assertRedirect('/email/verify');

        $this->assertSame('pelanggan', User::where('email', 'siti@example.test')->value('role'));
    }

    public function test_registration_requires_phone_and_address(): void
    {
        $this->post('/daftar', $this->dataDaftar(['no_hp' => '', 'alamat' => '']))
            ->assertSessionHasErrors(['no_hp', 'alamat']);

        $this->post('/daftar', $this->dataDaftar(['no_hp' => 'abc']))
            ->assertSessionHasErrors('no_hp');

        $this->assertSame(0, User::count());
    }

    public function test_registration_rejects_duplicate_email_ignoring_case(): void
    {
        User::factory()->pelanggan()->create(['email' => 'siti@example.test']);

        $this->post('/daftar', $this->dataDaftar())->assertSessionHasErrors('email');
    }

    public function test_registration_requires_matching_password_of_8_chars(): void
    {
        $this->post('/daftar', $this->dataDaftar(['password' => 'pendek', 'password_confirmation' => 'pendek']))
            ->assertSessionHasErrors('password');

        $this->post('/daftar', $this->dataDaftar(['password_confirmation' => 'beda-banget']))
            ->assertSessionHasErrors('password');
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/daftar', $this->dataDaftar(['email' => "u{$i}@example.test"]));
            auth()->logout();
        }

        $this->post('/daftar', $this->dataDaftar(['email' => 'u9@example.test']))->assertStatus(429);
    }

    public function test_registration_does_not_expose_existing_orders_with_same_phone_number(): void
    {
        $lama = Pesanan::factory()->create(['no_hp' => '081234567890']);

        $this->post('/daftar', $this->dataDaftar())->assertRedirect('/email/verify');
        $user = User::where('email', 'siti@example.test')->firstOrFail();

        $this->assertNull($lama->fresh()->user_id);
        $this->actingAs($user)->get('/riwayat')->assertOk()->assertDontSee($lama->no_pesanan);
    }

    public function test_customer_login_goes_to_home_and_admin_login_goes_to_dashboard(): void
    {
        User::factory()->pelanggan()->create(['email' => 'c@example.test', 'password' => bcrypt('password')]);
        User::factory()->create(['email' => 'a@example.test', 'password' => bcrypt('password')]);

        $this->post('/login', ['email' => 'c@example.test', 'password' => 'password'])->assertRedirect('/');
        auth()->logout();

        $this->post('/login', ['email' => 'a@example.test', 'password' => 'password'])->assertRedirect('/dashboard');
    }

    public function test_signed_in_users_visiting_login_or_register_are_sent_to_their_home(): void
    {
        $this->actingAs(User::factory()->pelanggan()->create())->get('/login')->assertRedirect('/');
        $this->get('/daftar')->assertRedirect('/');

        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect('/dashboard');
    }

    public function test_customer_cannot_access_admin_pages(): void
    {
        $this->actingAs(User::factory()->pelanggan()->create());

        foreach (['/dashboard', '/pesanan', '/pesanan/create', '/menu', '/laporan/porsi', '/laporan/pendapatan', '/keamanan'] as $url) {
            $this->get($url)->assertRedirect('/');
        }

        $pesanan = Pesanan::factory()->create();
        $this->post("/pesanan/{$pesanan->id}/bayar")->assertRedirect('/');
        $this->delete("/pesanan/{$pesanan->id}")->assertRedirect('/');
        $this->assertNotNull($pesanan->fresh());
    }

    public function test_admin_cannot_access_customer_pages(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/riwayat')->assertRedirect('/dashboard');
        $this->get('/profil')->assertRedirect('/dashboard');
    }

    public function test_guest_is_sent_to_login_for_customer_pages(): void
    {
        $this->get('/riwayat')->assertRedirect('/login');
        $this->get('/profil')->assertRedirect('/login');
        $this->get('/pesan/terima-kasih')->assertRedirect('/login');
    }

    public function test_old_pesan_address_redirects_to_home(): void
    {
        $this->get('/pesan')->assertRedirect('/');
    }

    public function test_header_nav_differs_by_role(): void
    {
        $this->actingAs(User::factory()->pelanggan()->create())->get('/')
            ->assertSee('Riwayat')->assertSee('Profil')->assertDontSee('Dashboard');
    }

    public function test_riwayat_shows_only_own_orders(): void
    {
        $saya = User::factory()->pelanggan()->create();
        $orang = User::factory()->pelanggan()->create();
        $milikSaya = Pesanan::factory()->create(['user_id' => $saya->id]);
        $milikOrang = Pesanan::factory()->create(['user_id' => $orang->id]);
        $tanpaAkun = Pesanan::factory()->create();

        $this->actingAs($saya)->get('/riwayat')->assertOk()
            ->assertSee($milikSaya->no_pesanan)
            ->assertDontSee($milikOrang->no_pesanan)
            ->assertDontSee($tanpaAkun->no_pesanan);
    }

    public function test_riwayat_does_not_show_order_status(): void
    {
        $saya = User::factory()->pelanggan()->create();
        Pesanan::factory()->create(['user_id' => $saya->id, 'status' => 'diantar', 'status_bayar' => 'lunas']);

        $this->actingAs($saya)->get('/riwayat')->assertOk()
            ->assertDontSee('Diantar')->assertDontSee('Lunas');
    }

    public function test_profile_can_be_updated(): void
    {
        $user = User::factory()->pelanggan()->create();

        $this->actingAs($user)->put('/profil', [
            'name' => 'Nama Baru',
            'email' => 'Baru@Example.test',
            'no_hp' => '085711112222',
            'alamat' => 'Alamat baru 1',
        ])->assertRedirect('/email/verify'); // email berubah -> verifikasi ulang

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('baru@example.test', $user->email);
        $this->assertSame('085711112222', $user->no_hp);
        $this->assertSame('Alamat baru 1', $user->alamat);
    }

    public function test_profile_cannot_change_role_or_take_existing_email(): void
    {
        $user = User::factory()->pelanggan()->create();
        User::factory()->create(['email' => 'ada@example.test']);

        $data = ['name' => 'X', 'email' => $user->email, 'no_hp' => '0811111111', 'alamat' => 'A'];

        $this->actingAs($user)->put('/profil', $data + ['role' => 'admin']);
        $this->assertSame('pelanggan', $user->fresh()->role);

        $this->put('/profil', array_merge($data, ['email' => 'ada@example.test']))
            ->assertSessionHasErrors('email');
    }

    public function test_password_change_requires_current_password(): void
    {
        $user = User::factory()->pelanggan()->create(['password' => bcrypt('lama-lama-1')]);
        $data = ['name' => 'X', 'email' => $user->email, 'no_hp' => '0811111111', 'alamat' => 'A'];

        $this->actingAs($user)->put('/profil', $data + [
            'password_lama' => 'salah', 'password' => 'baru-baru-1', 'password_confirmation' => 'baru-baru-1',
        ])->assertSessionHasErrors('password_lama');
        $this->assertTrue(Hash::check('lama-lama-1', $user->fresh()->password));

        $this->put('/profil', $data + [
            'password_lama' => 'lama-lama-1', 'password' => 'baru-baru-1', 'password_confirmation' => 'baru-baru-1',
        ])->assertRedirect('/profil');
        $this->assertTrue(Hash::check('baru-baru-1', $user->fresh()->password));
    }

    public function test_thank_you_page_hides_another_customers_order(): void
    {
        $orang = User::factory()->pelanggan()->create();
        $pesanan = Pesanan::factory()->create(['user_id' => $orang->id]);

        $this->actingAs(User::factory()->pelanggan()->create())
            ->withSession(['pesanan_id' => $pesanan->id])
            ->get('/pesan/terima-kasih')->assertOk()->assertDontSee($pesanan->no_pesanan);
    }
}

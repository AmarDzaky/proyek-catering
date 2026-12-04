<?php

namespace Tests\Feature;

use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesananTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    private function pelanggan(): User
    {
        return User::factory()->pelanggan()->create();
    }

    private function pesananPayload(array $overrides = []): array
    {
        $menuA = Menu::factory()->create(['harga_satuan' => 20000]);
        $menuB = Menu::factory()->create(['harga_satuan' => 8000]);

        return array_merge([
            'nama_pemesan' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'alamat_kirim' => 'Jl. Merdeka No.10',
            'tanggal_kirim' => now()->addDay()->toDateString(),
            'items' => [
                ['menu_id' => $menuA->id, 'jumlah' => 2],
                ['menu_id' => $menuB->id, 'jumlah' => 1],
            ],
        ], $overrides);
    }

    public function test_customer_storefront_is_visible_to_guests(): void
    {
        $this->get('/')->assertOk()->assertSee('Meja penuh rasa.');
    }

    public function test_storefront_explains_ordering_rules_and_shows_whatsapp_only_when_configured(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Sebelum memesan')
            ->assertSee('Pesan paling lambat H-1')
            ->assertDontSee('wa.me');

        config(['catering.kontak.whatsapp' => '081234567890', 'catering.kontak.area_antar' => 'Surabaya']);

        $this->get('/')->assertOk()
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSee('Area antar')
            ->assertSee('Surabaya');
    }

    public function test_guest_sees_login_button_in_header_and_cannot_order_from_the_form(): void
    {
        Menu::factory()->create();

        $html = $this->get('/')->assertOk()
            ->assertSee('href="'.url('/login').'"', false)
            ->assertSee('Masuk untuk memesan')
            ->getContent();

        $this->assertStringNotContainsString('id="formPesanan"', $html);
        $this->assertStringNotContainsString('add-menu', $html);
        $this->assertStringNotContainsString('action="'.url('/logout').'"', $html);
    }

    public function test_signed_in_customer_sees_order_form_prefilled_from_profile(): void
    {
        $user = User::factory()->pelanggan()->create(['name' => 'Siti Aminah', 'no_hp' => '08111222333', 'alamat' => 'Jl. Kenanga 7']);

        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('id="formPesanan"', false)
            ->assertSee('Siti Aminah')
            ->assertSee('08111222333')
            ->assertSee('Jl. Kenanga 7');
    }

    public function test_storefront_groups_menu_by_type_and_shows_description(): void
    {
        Menu::factory()->create(['nama_menu' => 'Tumpeng Uji', 'jenis' => 'tumpeng', 'deskripsi' => 'Untuk 15 orang']);
        Menu::factory()->create(['nama_menu' => 'Kotak Uji', 'jenis' => 'nasi_kotak']);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Nasi kotak', 'Kotak Uji', 'Tumpeng', 'Tumpeng Uji', 'Untuk 15 orang'])
            ->assertSee('/ kotak')
            ->assertSee('/ tumpeng');
    }

    public function test_thank_you_page_shows_order_summary_once(): void
    {
        $this->actingAs($this->pelanggan())->post('/pesan', $this->pesananPayload());
        $nomor = Pesanan::first()->no_pesanan;

        $this->get('/pesan/terima-kasih')->assertOk()
            ->assertSee($nomor)
            ->assertSee('081234567890');

        $this->get('/pesan/terima-kasih')->assertOk()->assertDontSee($nomor);
    }

    public function test_admin_is_redirected_from_storefront_to_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/')->assertRedirect('/dashboard');

        $this->get('/pesanan/create')->assertOk()->assertDontSee('Meja penuh rasa.');
    }

    public function test_guest_cannot_access_order_list(): void
    {
        $this->get('/pesanan')->assertRedirect('/login');
    }

    public function test_admin_can_create_order_with_auto_total(): void
    {
        $this->actingAs($this->admin())
            ->post('/pesanan', $this->pesananPayload())
            ->assertRedirect('/pesanan');

        $pesanan = Pesanan::first();

        $this->assertSame('Budi Santoso', $pesanan->nama_pemesan);
        $this->assertSame(48000.0, (float) $pesanan->total_harga); // 2*20000 + 1*8000
        $this->assertTrue($pesanan->status === StatusPesanan::MenungguKonfirmasi);
        $this->assertTrue($pesanan->status_bayar === StatusBayar::BelumLunas);
        $this->assertStringStartsWith('PO-', $pesanan->no_pesanan);
        $this->assertCount(2, $pesanan->detailPesanan);
    }

    public function test_create_order_requires_items(): void
    {
        $payload = $this->pesananPayload(['items' => []]);

        $this->actingAs($this->admin())
            ->post('/pesanan', $payload)
            ->assertSessionHasErrors('items');
    }

    public function test_create_order_requires_tomorrow_or_later(): void
    {
        $payload = $this->pesananPayload(['tanggal_kirim' => now()->subDay()->toDateString()]);

        $this->actingAs($this->admin())
            ->post('/pesanan', $payload)
            ->assertSessionHasErrors('tanggal_kirim');

        $this->assertSame(0, Pesanan::count());
    }

    public function test_admin_can_change_status_and_payment(): void
    {
        $pesanan = Pesanan::factory()->create([
            'status' => 'menunggu_konfirmasi',
            'status_bayar' => 'belum_lunas',
        ]);
        $this->actingAs($this->admin());

        $this->post("/pesanan/{$pesanan->id}/status", ['status' => 'diproses'])
            ->assertRedirect();

        $this->assertSame('diproses', $pesanan->fresh()->status->value);

        $this->post("/pesanan/{$pesanan->id}/bayar")->assertRedirect();
        $this->assertSame('lunas', $pesanan->fresh()->status_bayar->value);
    }

    public function test_guest_cannot_create_order_via_pesan(): void
    {
        $this->post('/pesan', $this->pesananPayload())->assertRedirect('/login');

        $this->assertSame(0, Pesanan::count());
    }

    public function test_customer_can_create_order_and_it_is_linked_to_account(): void
    {
        $user = $this->pelanggan();

        $this->actingAs($user)->post('/pesan', $this->pesananPayload())
            ->assertRedirect('/pesan/terima-kasih');

        $this->assertSame(1, Pesanan::count());
        $this->assertSame($user->id, Pesanan::first()->user_id);
    }

    public function test_admin_cannot_order_via_customer_form(): void
    {
        $this->actingAs($this->admin())->post('/pesan', $this->pesananPayload())
            ->assertRedirect('/dashboard');

        $this->assertSame(0, Pesanan::count());
    }
}

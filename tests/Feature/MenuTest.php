<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_menu(): void
    {
        $this->get('/menu')->assertRedirect('/login');
    }

    public function test_admin_can_create_menu(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/menu', [
                'nama_menu' => 'Nasi Uduk',
                'jenis' => 'harian',
                'harga_satuan' => 12000,
                'tersedia' => 1,
            ])->assertRedirect('/menu');

        $this->assertDatabaseHas('menu', ['nama_menu' => 'Nasi Uduk', 'harga_satuan' => 12000]);
    }

    public function test_create_menu_requires_numeric_price(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/menu', ['nama_menu' => 'X', 'jenis' => 'harian', 'harga_satuan' => 'abc'])
            ->assertSessionHasErrors('harga_satuan');
    }

    public function test_admin_can_toggle_availability(): void
    {
        $menu = Menu::factory()->create(['tersedia' => true]);

        $this->actingAs(User::factory()->create())
            ->patch("/menu/{$menu->id}/tersedia")
            ->assertRedirect();

        $this->assertFalse($menu->fresh()->tersedia);
    }

    public function test_menu_used_in_order_cannot_be_deleted(): void
    {
        $menu = Menu::factory()->create();
        $pesanan = Pesanan::factory()->create();
        DetailPesanan::create([
            'pesanan_id' => $pesanan->id,
            'menu_id' => $menu->id,
            'jumlah' => 1,
            'harga_satuan' => $menu->harga_satuan,
            'subtotal' => $menu->harga_satuan,
        ]);

        $this->actingAs(User::factory()->create())
            ->delete("/menu/{$menu->id}")
            ->assertRedirect();

        $this->assertDatabaseHas('menu', ['id' => $menu->id]);
    }

    public function test_admin_can_upload_menu_photo(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/menu', [
                'nama_menu' => 'Menu Foto',
                'jenis' => 'harian',
                'harga_satuan' => '15000',
                'tersedia' => '1',
                'foto' => \Illuminate\Http\UploadedFile::fake()->image('menu.jpg', 100, 80),
            ])->assertRedirect('/menu');

        $menu = Menu::where('nama_menu', 'Menu Foto')->first();
        $this->assertNotNull($menu->foto);
        $this->assertStringStartsWith('images/menu/', $menu->foto);
        $this->assertFileExists(public_path($menu->foto));

        @unlink(public_path($menu->foto));
    }

    public function test_admin_can_replace_and_remove_menu_photo(): void
    {
        $menu = Menu::factory()->create(['foto' => 'images/menu/menu-old.jpg']);
        // Berkas lama palsu agar penghapusan file tidak error.
        @mkdir(public_path('images/menu'));
        file_put_contents(public_path('images/menu/menu-old.jpg'), 'x');

        $this->actingAs(User::factory()->create())
            ->post("/menu/{$menu->id}", [
                '_method' => 'PUT',
                'nama_menu' => $menu->nama_menu,
                'jenis' => $menu->jenis,
                'harga_satuan' => '15000',
                'foto' => \Illuminate\Http\UploadedFile::fake()->image('baru.png', 60, 60),
            ])->assertRedirect('/menu');

        $menu->refresh();
        $this->assertStringStartsWith('images/menu/', $menu->foto);
        $this->assertFileDoesNotExist(public_path('images/menu/menu-old.jpg'));

        $this->post("/menu/{$menu->id}", [
            '_method' => 'PUT',
            'nama_menu' => $menu->nama_menu,
            'jenis' => $menu->jenis,
            'harga_satuan' => '15000',
            'hapus_foto' => '1',
        ])->assertRedirect('/menu');

        $this->assertDatabaseHas('menu', ['id' => $menu->id, 'foto' => null]);
        @unlink(public_path($menu->fresh()->foto ?? ''));
    }
}

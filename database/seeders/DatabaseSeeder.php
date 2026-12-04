<?php

namespace Database\Seeders;

use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        // Pakai ADMIN_PASSWORD bila diisi. Di mode lokal bawaannya "password"
        // (admin / password); di luar lokal dibuat acak dan ditampilkan sekali.
        $adminPassword = env('ADMIN_PASSWORD')
            ?: (app()->isLocal() ? 'password' : \Illuminate\Support\Str::password(20));

        if (! app()->isLocal() && strlen((string) $adminPassword) < 12) {
            throw new \RuntimeException('ADMIN_PASSWORD minimal 12 karakter.');
        }
        // forceFill: 'role' sengaja tidak fillable.
        User::query()->firstOrNew(['email' => 'admin'])
            ->forceFill(['name' => 'Admin Catering', 'password' => $adminPassword, 'role' => User::ROLE_ADMIN])
            ->save();
        $this->command?->warn("Kredensial admin: admin / {$adminPassword}");

        // Menu contoh
        $menu = [
            ['nama_menu' => 'Nasi Ayam Goreng', 'jenis' => 'harian', 'harga_satuan' => 15000],
            ['nama_menu' => 'Nasi Rendang', 'jenis' => 'harian', 'harga_satuan' => 18000],
            ['nama_menu' => 'Nasi Kotak Ayam', 'jenis' => 'nasi_kotak', 'harga_satuan' => 20000],
            ['nama_menu' => 'Nasi Kotak Rendang', 'jenis' => 'nasi_kotak', 'harga_satuan' => 25000],
            ['nama_menu' => 'Nasi Kotak Sate', 'jenis' => 'nasi_kotak', 'harga_satuan' => 25000],
            ['nama_menu' => 'Tumpeng Mini', 'jenis' => 'tumpeng', 'harga_satuan' => 350000],
            ['nama_menu' => 'Tumpeng Besar', 'jenis' => 'tumpeng', 'harga_satuan' => 500000],
            ['nama_menu' => 'Ayam Goreng', 'jenis' => 'harian', 'harga_satuan' => 8000],
        ];
        foreach ($menu as $m) {
            Menu::create($m);
        }

        // 30 pesanan contoh + rincian
        Pesanan::factory()->count(30)->create()->each(function (Pesanan $pesanan) {
            $items = Menu::inRandomOrder()->take(rand(1, 3))->get();
            $total = 0;
            foreach ($items as $menuItem) {
                $jumlah = rand(1, 10);
                $subtotal = (float) $menuItem->harga_satuan * $jumlah;
                $total += $subtotal;
                DetailPesanan::create([
                    'pesanan_id' => $pesanan->id,
                    'menu_id' => $menuItem->id,
                    'jumlah' => $jumlah,
                    'harga_satuan' => $menuItem->harga_satuan,
                    'subtotal' => $subtotal,
                ]);
            }
            $pesanan->update(['total_harga' => $total]);
        });
    }
}

<?php

use App\Http\Controllers\Auth\DaftarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KeamananController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PesananController;
use Illuminate\Support\Facades\Route;

// Beranda = etalase menu + pemesanan. Admin yang membukanya dialihkan ke /dashboard.
Route::get('/', [PesananController::class, 'beranda'])->name('beranda');

// Health check hanya dari loopback (monitoring lokal), bukan publik.
Route::get('/up', function () {
    abort_unless(in_array(request()->ip(), ['127.0.0.1', '::1'], true), 404);

    return response()->json(['status' => 'ok']);
});

// Login, logout, dan tantangan MFA disediakan Fortify (lihat FortifyServiceProvider).

// Alamat lama formulir publik: tetap diarahkan ke beranda.
Route::get('/pesan', fn () => redirect('/'));

Route::middleware('guest')->group(function () {
    Route::get('/daftar', [DaftarController::class, 'create'])->name('daftar');
    Route::post('/daftar', [DaftarController::class, 'store'])->middleware('throttle:daftar');
});

// Area pelanggan: wajib punya akun (dengan email terverifikasi) untuk memesan.
Route::middleware(['auth', 'peran:pelanggan'])->group(function () {
    Route::middleware('verified')->group(function () {
        Route::post('/pesan', [PesananController::class, 'storePelanggan'])->middleware('throttle:pesan-publik');
        Route::get('/pesan/terima-kasih', [PesananController::class, 'terimaKasih']);
    });

    Route::get('/riwayat', [PelangganController::class, 'riwayat'])->name('riwayat');
    Route::get('/profil', [PelangganController::class, 'profil'])->name('profil');
    Route::put('/profil', [PelangganController::class, 'updateProfil']);
});

// Area admin.
Route::middleware(['auth', 'peran:admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('keamanan', [KeamananController::class, 'index'])->name('keamanan');

    Route::resource('menu', MenuController::class)->except(['show']);
    Route::patch('menu/{menu}/tersedia', [MenuController::class, 'toggleTersedia']);

    Route::get('pesanan', [PesananController::class, 'index'])->name('pesanan.index');
    // Sebelum route model binding {pesanan}, supaya /pesanan/export tidak dianggap ID.
    Route::get('pesanan/export', [PesananController::class, 'export'])->name('pesanan.export');
    Route::get('pesanan/create', [PesananController::class, 'create'])->name('pesanan.create');
    Route::post('pesanan', [PesananController::class, 'store']);
    Route::get('pesanan/{pesanan}', [PesananController::class, 'show'])->name('pesanan.show');
    Route::post('pesanan/{pesanan}/status', [PesananController::class, 'changeStatus']);
    Route::post('pesanan/{pesanan}/bayar', [PesananController::class, 'toggleBayar']);
    Route::delete('pesanan/{pesanan}', [PesananController::class, 'destroy']);

    Route::get('laporan/porsi', [LaporanController::class, 'porsi'])->name('laporan.porsi');
    Route::get('laporan/pendapatan', [LaporanController::class, 'pendapatan'])->name('laporan.pendapatan');
});

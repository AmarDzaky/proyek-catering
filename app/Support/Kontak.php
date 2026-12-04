<?php

namespace App\Support;

/**
 * Info kontak & aturan pemesanan untuk pelanggan, dari config('catering.kontak').
 * Hanya nilai yang diisi pemilik yang dikembalikan; tidak ada nilai bawaan karangan.
 */
class Kontak
{
    /** @return array<string, string> */
    public static function info(): array
    {
        $kontak = (array) config('catering.kontak', []);
        $label = [
            'jam_layanan' => 'Jam layanan',
            'area_antar' => 'Area antar',
            'minimal_pesanan' => 'Minimal pesanan',
            'catatan_pembayaran' => 'Pembayaran',
        ];

        $hasil = [];
        foreach ($label as $kunci => $nama) {
            $nilai = trim((string) ($kontak[$kunci] ?? ''));
            if ($nilai !== '') {
                $hasil[$nama] = $nilai;
            }
        }

        return $hasil;
    }

    /** Tautan wa.me dari nomor di .env (08xx atau +62xx); null bila belum diisi. */
    public static function whatsappUrl(?string $pesan = null): ?string
    {
        $nomor = preg_replace('/\D+/', '', (string) config('catering.kontak.whatsapp', ''));
        if ($nomor === '') {
            return null;
        }
        if (str_starts_with($nomor, '0')) {
            $nomor = '62'.substr($nomor, 1);
        }

        return 'https://wa.me/'.$nomor.($pesan ? '?text='.rawurlencode($pesan) : '');
    }
}

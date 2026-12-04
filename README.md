# Aplikasi Pencatatan Pesanan Usaha Catering

Aplikasi web (PWA) berbasis **Laravel 13** untuk usaha catering rumahan: mencatat pesanan secara digital menggantikan buku tulis, menampilkan daftar pesanan harian, merekap porsi per menu (dasar belanja bahan), dan merekap pendapatan harian.

## Fitur

- Pencatatan pesanan digital menggantikan buku tulis, dengan nomor pesanan otomatis.
- Manajemen menu & ketersediaan (harian / nasi kotak / tumpeng).
- Rincian setiap pesanan dengan snapshot harga saat pemesanan (perubahan harga menu tidak mengubah pesanan lama).
- Rekap porsi per menu (dasar belanja bahan) dan rekap pendapatan harian.
- Status pesanan (menunggu konfirmasi → diproses → diantar → selesai) & status bayar (belum lunas / lunas).
- Hapus pesanan bersifat *soft delete* (`deleted_at`) — data tetap tersimpan untuk audit.
- Beranda `/` = etalase menu. Memesan wajib punya akun pelanggan (daftar dengan nama, email, nomor HP, alamat rumah); pelanggan punya riwayat pesanan dan profil.
- Login admin (email/username) + pembatasan laju (rate limit) bawaan. Admin yang login otomatis diarahkan ke `/dashboard`, bukan ke halaman pemesanan.
- PWA: dapat diinstal & bekerja offline (cache aset).

## Persyaratan

- **Laravel Herd 1.30.0** (atau PHP ≥ 8.3) — Laravel 13 butuh PHP 8.3+.
- Composer (bundled oleh Herd).
- SQLite (default) atau MySQL.

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
# buka http://localhost:8000
```

Login admin:

- Email / username: `admin`
- Password: `ADMIN_PASSWORD` yang diisi saat seeding. Seeder tidak lagi memakai
  password statis; kalau `ADMIN_PASSWORD` tidak diisi, password acak dibuat dan
  ditampilkan sekali di akhir `php artisan db:seed`.

```bash
ADMIN_PASSWORD='ganti-ini' php artisan migrate:fresh --seed
```

Akun yang sudah ada di database lama tetap memakai password lamanya — ganti
lewat `php artisan tinker` bila instalasi tersebut pernah online:

```php
\App\Models\User::where('email','admin')->update(['password' => bcrypt('password-baru-yang-kuat')]);
```

Ganti password admin (minimal 12 karakter, tanpa menulis password ke riwayat shell):

```bash
php artisan catering:admin-password
php artisan catering:admin-password 'PasswordBaruYangKuat'   # non-interaktif
```

## Testing

```bash
php artisan test
```

Suite PHPUnit memakai SQLite `:memory:` (tanpa perlu setup database terpisah). Cakupan:
- **Feature:** Auth, Menu, Pesanan, Laporan, Keamanan (security), regression (FixesRegressionTest), tabel porsi.
- **Unit:** Scalar.

## Sebelum online (checklist produksi)

- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`.
- `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax` — hanya jika situs disajikan lewat **HTTPS**.
- `php.ini`: `expose_php=Off`; arahkan docroot ke folder `public/` (jangan ke root proyek).
- Aktifkan HTTPS + HSTS di server/web proxy (aplikasi hanya mengirim HSTS bila request sudah HTTPS).
- `php artisan migrate --force` (menambah kolom `deleted_at`: hapus pesanan bersifat *soft delete*, data tetap tersimpan untuk audit).
- Batas laju bawaan: login 5/menit per identifier + 30/menit per IP, formulir publik 6/menit + 60/hari per IP.

## Info untuk pelanggan (beranda `/`)

Isi di `.env` sebelum online; yang dikosongkan tidak ditampilkan. Tanpa WhatsApp, pelanggan tidak punya jalur bertanya selain menunggu telepon.

```
CATERING_WHATSAPP=0812xxxxxxx
CATERING_JAM_LAYANAN=
CATERING_AREA_ANTAR=
CATERING_MINIMAL_PESANAN=
CATERING_CATATAN_PEMBAYARAN=
```

Keterangan singkat tiap menu (isi paket, jumlah orang yang terlayani) diisi lewat Admin → Menu → Edit.

## Data contoh (Seeder)

- 1 akun admin
- 8 menu (harian, nasi kotak, tumpeng)
- 30 pesanan + rincian detail (total harga terhitung otomatis)

## Struktur domain (3 tabel utama)

| Tabel | Catatan |
|---|---|
| `menu` | nama_menu, jenis (harian/nasi_kotak/tumpeng), harga_satuan, tersedia |
| `pesanan` | no_pesanan (auto), nama_pemesan, no_hp, alamat_kirim, tanggal_kirim, total_harga, status, status_bayar, catatan |
| `detail_pesanan` | pesanan_id, menu_id, jumlah, harga_satuan (snapshot), subtotal |

- Status pesanan: `menunggu_konfirmasi → diproses → diantar → selesai`.
- Status bayar: `belum_lunas / lunas`.
- `harga_satuan` di `detail_pesanan` mencatat harga saat pesanan dibuat (perubahan harga menu tidak mengubah pesanan lama).
- Data pemesan disimpan langsung di `pesanan` (pelanggan memesan ulang → isi data diri lagi).

## Dokumen perencanaan

- PRD, Requirements, Features, USER_FLOW, Database, API, Arch, ROADMAP, dan catatan desain UI dikelola di luar repo (folder docs lokal), sehingga tidak ikut ter-commit.

## Kredit

- Ikon: [Lucide](https://lucide.dev), lisensi ISC (komponen `resources/views/components/icon.blade.php`).

## Email (verifikasi akun & lupa password)

Pelanggan wajib memverifikasi email sebelum bisa memesan, dan bisa mengatur ulang password lewat `/forgot-password`. Admin tidak perlu verifikasi.

Isi di `.env` (contoh):

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.contoh.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_SCHEME=null
MAIL_FROM_ADDRESS="noreply@domain-anda.com"
MAIL_FROM_NAME="CateringKu"
```

Lalu `php artisan config:clear`. `APP_URL` harus sesuai alamat situs, karena dipakai membentuk tautan di email. Dengan `MAIL_MAILER=log`, isi email hanya ditulis ke `storage/logs/laravel.log` (berguna untuk uji lokal). Bila pengiriman gagal, pendaftaran tetap berhasil dan pelanggan bisa menekan "Kirim ulang email" di halaman verifikasi.

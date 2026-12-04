@echo off
setlocal EnableDelayedExpansion
cd /d "%~dp0"

rem Cari PHP Herd: coba versi terbaru dulu (composer.lock butuh PHP 8.4 ke atas).
set "HERD=%USERPROFILE%\.config\herd\bin"
set "PHP_BIN="
for %%V in (php85 php84) do (
  if not defined PHP_BIN if exist "%HERD%\%%V\php.exe" set "PHP_BIN=%HERD%\%%V\php.exe"
)
if not defined PHP_BIN (
  echo PHP Herd 8.4 atau 8.5 tidak ditemukan di: %HERD%
  echo Pasang lewat aplikasi Herd ^(Settings ^> PHP^), lalu jalankan ulang.
  pause
  exit /b 1
)
echo Memakai PHP: %PHP_BIN%

rem Persiapan sekali jalan: dependensi, .env, kunci aplikasi, database.
if not exist "vendor\autoload.php" (
  echo Menginstal dependensi ^(composer install^)...
  "%PHP_BIN%" "%HERD%\composer.phar" install --no-interaction
  if errorlevel 1 ( echo composer install gagal. & pause & exit /b 1 )
)
if not exist ".env" (
  copy ".env.example" ".env" >nul
  "%PHP_BIN%" artisan key:generate
)
if not exist "database\database.sqlite" (
  type nul > "database\database.sqlite"
  "%PHP_BIN%" artisan migrate --seed --force
  echo.
  echo Login admin: admin / password ^(khusus mode lokal^).
  echo.
) else (
  "%PHP_BIN%" artisan migrate --force
)

echo CateringKu pelanggan: http://127.0.0.1:8000/  (daftar: /daftar)
echo CateringKu admin: http://127.0.0.1:8000/login  (admin otomatis ke /dashboard)
echo Biarkan jendela ini terbuka saat memakai website atau Device Toolbar.
echo Ctrl+C untuk menghentikan server. Jangan jalankan dua server pada port yang sama.
"%PHP_BIN%" artisan optimize:clear
"%PHP_BIN%" artisan serve --host=127.0.0.1 --port=8000 --no-reload
if errorlevel 1 (
  echo Server berhenti dengan error. Periksa apakah port 8000 sudah dipakai.
  pause
  exit /b 1
)

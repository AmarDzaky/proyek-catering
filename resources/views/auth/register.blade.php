<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="only light">
    <link rel="stylesheet" href="{{ url('/css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <title>Daftar — CateringKu</title>
</head>
<body class="login-page">
    <main class="login-card">
        <div class="login-logo">
            @include('layouts.brand-mark')
            CateringKu
        </div>
        <div class="login-intro">
            <h1>Buat akun pelanggan</h1>
            <p>Isi data sekali, lalu pesan kapan saja. Nomor HP dan alamat dipakai untuk konfirmasi dan pengantaran.</p>
        </div>

        @if($errors->any())
            <div class="alert alert-err" role="alert">
                <ul class="list">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ url('/daftar') }}">
            @csrf
            <div class="field">
                <label for="name">Nama lengkap</label>
                <input id="name" type="text" name="name" value="{{ \App\Support\Scalar::str(old('name')) }}" maxlength="100" autocomplete="name" required autofocus>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ \App\Support\Scalar::str(old('email')) }}" maxlength="255" autocomplete="email" required>
            </div>
            <div class="field">
                <label for="no_hp">Nomor HP</label>
                <input id="no_hp" type="tel" inputmode="tel" name="no_hp" value="{{ \App\Support\Scalar::str(old('no_hp')) }}" maxlength="15" autocomplete="tel" placeholder="08xxxxxxxxxx" required>
            </div>
            <div class="field">
                <label for="alamat">Alamat rumah</label>
                <textarea id="alamat" name="alamat" rows="2" maxlength="500" autocomplete="street-address" required>{{ \App\Support\Scalar::str(old('alamat')) }}</textarea>
            </div>
            <div class="field">
                <label for="password">Password (minimal 8 karakter)</label>
                <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required>
            </div>
            <div class="field">
                <label for="password_confirmation">Ulangi password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn btn-primary">Daftar</button>
        </form>
        <div class="login-alt">
            Sudah punya akun? <a href="{{ url('/login') }}">Masuk</a> · <a href="{{ url('/') }}">Lihat menu</a>
        </div>
    </main>
</body>
</html>

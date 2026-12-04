<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="only light">
    <link rel="stylesheet" href="{{ url('/css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <title>Verifikasi MFA — CateringKu</title>
</head>
<body class="login-page">
    <main class="login-card">
        <div class="login-logo">
            @include('layouts.brand-mark')
            CateringKu
        </div>
        <div class="login-intro">
            <h1>Verifikasi dua langkah</h1>
            <p>Masukkan kode 6 digit dari aplikasi authenticator Anda.</p>
        </div>

        @if($errors->any())
            <div class="alert alert-err">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ url('/two-factor-challenge') }}">
            @csrf
            <div class="field">
                <label for="code">Kode autentikasi</label>
                <input id="code" type="text" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" autofocus>
            </div>
            <details class="mfa-recovery" @if($errors->has('recovery_code')) open @endif>
                <summary>Gunakan kode pemulihan</summary>
                <div class="field">
                    <label for="recovery_code">Kode pemulihan</label>
                    <input id="recovery_code" type="text" name="recovery_code" autocomplete="off" spellcheck="false">
                </div>
            </details>
            <label class="check-row">
                <input type="checkbox" name="remember_device" value="1"> Ingat perangkat ini selama {{ \App\Support\TrustedDevice::DAYS }} hari
            </label>
            <button type="submit" class="btn btn-primary">Verifikasi</button>
        </form>
        <div class="login-alt">
            <a href="{{ url('/login') }}">Kembali ke halaman masuk</a>
        </div>
    </main>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="only light">
    <link rel="stylesheet" href="{{ url('/css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <title>Password baru — CateringKu</title>
</head>
<body class="login-page">
    <main class="login-card">
        <div class="login-logo">
            @include('layouts.brand-mark')
            CateringKu
        </div>
        <div class="login-intro">
            <h1>Buat password baru</h1>
            <p>Pilih password baru untuk akun Anda (minimal 8 karakter).</p>
        </div>

        @if($errors->any())
            <div class="alert alert-err" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ url('/reset-password') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ \App\Support\Scalar::str(old('email', $request->query('email'))) }}" autocomplete="email" required>
            </div>
            <div class="field">
                <label for="password">Password baru</label>
                <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required autofocus>
            </div>
            <div class="field">
                <label for="password_confirmation">Ulangi password baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn btn-primary">Simpan password</button>
        </form>
    </main>
</body>
</html>

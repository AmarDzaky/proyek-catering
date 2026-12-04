<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="only light">
    <link rel="stylesheet" href="{{ url('/css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <title>Masuk — CateringKu</title>
</head>
<body class="login-page">
    <main class="login-card">
        <div class="login-logo">
            @include('layouts.brand-mark')
            CateringKu
        </div>
        <div class="login-intro">
            <h1>Selamat datang kembali</h1>
            <p>Masuk untuk mengelola pesanan dan menu catering.</p>
        </div>

        @if($errors->any())
            <div class="alert alert-err">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ url('/login') }}">
            @csrf
            <div class="field">
                <label for="email">Email / username</label>
                <input id="email" type="text" name="email" value="{{ \App\Support\Scalar::str(old('email')) }}" placeholder="admin" autocomplete="username" required autofocus>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required>
            </div>
            <label class="check-row">
                <input type="checkbox" name="remember"> Ingat saya
            </label>
            <button type="submit" class="btn btn-primary">Masuk</button>
        </form>
        @if(app()->isLocal())
            <div class="hint mt text-center">Mode lokal — demo: admin / password</div>
        @endif
        <div class="login-alt">
            Pelanggan? <a href="{{ url('/pesan') }}">Pesan di sini</a> tanpa login.
        </div>
    </main>
</body>
</html>

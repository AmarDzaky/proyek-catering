<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="only light">
    <link rel="stylesheet" href="{{ url('/css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <title>Lupa password — CateringKu</title>
</head>
<body class="login-page">
    <main class="login-card">
        <div class="login-logo">
            @include('layouts.brand-mark')
            CateringKu
        </div>
        <div class="login-intro">
            <h1>Lupa password?</h1>
            <p>Masukkan email akun Anda. Kami kirim tautan untuk membuat password baru.</p>
        </div>

        @if(session('status'))
            <div class="alert alert-ok" role="status">Jika email itu terdaftar, tautan pengaturan ulang password sudah dikirim. Cek kotak masuk dan folder spam.</div>
        @endif
        @if($errors->any())
            <div class="alert alert-err" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ url('/forgot-password') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ \App\Support\Scalar::str(old('email')) }}" autocomplete="email" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary">Kirim tautan</button>
        </form>
        <div class="login-alt"><a href="{{ url('/login') }}">Kembali ke halaman masuk</a></div>
    </main>
</body>
</html>

@extends('layouts.app')

@section('title', 'Profil')
@section('content')
    <div class="pagehead">
        <h1>Profil</h1>
        <div class="sub">Data ini terisi otomatis di formulir pesanan. Alamat kirim tetap bisa diubah per pesanan.</div>
    </div>

    <form method="POST" action="{{ url('/profil') }}">
        @csrf
        @method('PUT')

        <div class="card">
            <h2>Data diri</h2>
            <div class="grid2">
                <div class="field"><label for="name">Nama lengkap</label><input id="name" type="text" name="name" maxlength="100" autocomplete="name" value="{{ \App\Support\Scalar::str(old('name', $user->name)) }}" required></div>
                <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" maxlength="255" autocomplete="email" value="{{ \App\Support\Scalar::str(old('email', $user->email)) }}" required></div>
            </div>
            <div class="field"><label for="no_hp">Nomor HP</label><input id="no_hp" type="tel" inputmode="tel" name="no_hp" maxlength="15" autocomplete="tel" value="{{ \App\Support\Scalar::str(old('no_hp', $user->no_hp)) }}" required></div>
            <div class="field"><label for="alamat">Alamat rumah</label><textarea id="alamat" name="alamat" rows="2" maxlength="500" autocomplete="street-address" required>{{ \App\Support\Scalar::str(old('alamat', $user->alamat)) }}</textarea></div>
        </div>

        <div class="card">
            <h2>Ganti password</h2>
            <div class="hint">Kosongkan bila tidak ingin mengganti password.</div>
            <div class="field"><label for="password_lama">Password saat ini</label><input id="password_lama" type="password" name="password_lama" autocomplete="current-password"></div>
            <div class="grid2">
                <div class="field"><label for="password">Password baru (minimal 8 karakter)</label><input id="password" type="password" name="password" minlength="8" autocomplete="new-password"></div>
                <div class="field"><label for="password_confirmation">Ulangi password baru</label><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password"></div>
            </div>
        </div>

        <div class="form-actions form-actions-end">
            <button type="submit" class="btn btn-primary">Simpan profil</button>
        </div>
    </form>
@endsection

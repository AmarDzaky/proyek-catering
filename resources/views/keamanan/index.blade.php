@extends('layouts.app')

@section('title', 'Keamanan')
@section('content')
    @php
        $pesan = [
            'two-factor-authentication-enabled' => 'Pindai kode QR di bawah, lalu masukkan kode untuk menyelesaikan pengaktifan.',
            'two-factor-authentication-confirmed' => 'MFA aktif. Simpan kode pemulihan Anda.',
            'two-factor-authentication-disabled' => 'MFA dinonaktifkan.',
            'recovery-codes-generated' => 'Kode pemulihan baru dibuat. Kode lama tidak berlaku lagi.',
        ][session('status')] ?? null;
        $galat = $errors->getBag('confirmTwoFactorAuthentication');
    @endphp

    <div class="pagehead">
        <h1>Keamanan akun</h1>
        <div class="sub">Lindungi akun dengan verifikasi dua langkah (MFA).</div>
    </div>

    @if($pesan)
        <div class="alert alert-ok" role="status">{{ $pesan }}</div>
    @endif

    <div class="card card-narrow">
        <div class="card-head">
            <div>
                <h2>Verifikasi dua langkah</h2>
                <span class="sub-inline">
                    @if($aktif) Status: <strong>aktif</strong>
                    @elseif($menunggu) Status: <strong>menunggu konfirmasi</strong>
                    @else Status: <strong>nonaktif</strong>
                    @endif
                </span>
            </div>
        </div>

        @if($aktif)
            <p>Saat masuk, Anda diminta kode 6 digit dari aplikasi authenticator. Sisa kode pemulihan: <strong>{{ $sisaKode }}</strong>.</p>

            @if($kodePemulihan)
                <p class="hint">Simpan kode ini di tempat aman. Tiap kode hanya bisa dipakai sekali dan tidak akan ditampilkan lagi.</p>
                <ul class="mfa-codes">
                    @foreach($kodePemulihan as $kode)<li>{{ $kode }}</li>@endforeach
                </ul>
            @endif

            <div class="form-actions">
                <form class="inline-form" method="POST" action="{{ url('/user/two-factor-recovery-codes') }}">
                    @csrf
                    <button type="submit" class="btn btn-ghost">Buat ulang kode pemulihan</button>
                </form>
                <form class="inline-form" method="POST" action="{{ url('/user/two-factor-authentication') }}"
                      data-confirm="Nonaktifkan MFA? Akun Anda hanya dilindungi password."
                      data-confirm-title="Nonaktifkan MFA?" data-confirm-action="Nonaktifkan">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Nonaktifkan MFA</button>
                </form>
            </div>
        @elseif($menunggu)
            <p>1. Pindai kode QR dengan aplikasi authenticator (Google Authenticator, Authy, dsb.).</p>
            <div class="mfa-qr" role="img" aria-label="Kode QR untuk aplikasi authenticator">{!! $qrSvg !!}</div>
            <p class="hint">Tidak bisa memindai? Masukkan kunci ini secara manual: <code class="mfa-key">{{ $kunci }}</code></p>

            <p>2. Masukkan kode 6 digit yang tampil di aplikasi.</p>
            <form method="POST" action="{{ url('/user/confirmed-two-factor-authentication') }}">
                @csrf
                <div class="field">
                    <label for="code">Kode autentikasi</label>
                    <input id="code" type="text" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" required autofocus>
                    @if($galat->has('code'))<div class="hint" role="alert">{{ $galat->first('code') }}</div>@endif
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Konfirmasi &amp; aktifkan</button>
                </div>
            </form>
            <form class="inline-form" method="POST" action="{{ url('/user/two-factor-authentication') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-link">Batalkan</button>
            </form>
        @else
            <p>Tambahkan lapisan keamanan kedua: selain password, Anda memasukkan kode dari aplikasi authenticator di ponsel.</p>
            <form method="POST" action="{{ url('/user/two-factor-authentication') }}">
                @csrf
                <button type="submit" class="btn btn-primary">Aktifkan MFA</button>
            </form>
        @endif
    </div>
@endsection

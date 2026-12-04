@extends('layouts.app')

@section('title', 'Terima Kasih')
@section('content')
    <div class="card thanks-card">
        <div class="thanks-icon">
            <x-icon name="check" :size="28" />
        </div>
        <h1 class="thanks-title">Pesanan diterima</h1>
        <p class="thanks-text">
            Terima kasih! Pesanan Anda sudah tercatat dan berstatus <strong>menunggu konfirmasi</strong>.
            Pemilik catering akan menghubungi Anda untuk konfirmasi.
        </p>
        @if($pesanan)
            <dl class="thanks-summary">
                <dt>Nomor pesanan</dt><dd><strong>{{ $pesanan->no_pesanan }}</strong></dd>
                <dt>Tanggal kirim</dt><dd>{{ $pesanan->tanggal_kirim?->translatedFormat('l, j F Y') }}</dd>
                <dt>Menu</dt>
                <dd>@foreach($pesanan->detailPesanan as $d)<div>{{ $d->jumlah }} × {{ $d->menu?->nama_menu ?? 'Menu' }}</div>@endforeach</dd>
                <dt>Total</dt><dd>Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</dd>
                <dt>Kami hubungi</dt><dd>{{ $pesanan->no_hp }}</dd>
            </dl>
            <p class="hint">Simpan nomor pesanan ini bila ingin bertanya ke pemilik. Pesanan juga tersimpan di riwayat akun Anda.</p>
        @endif
        <div class="thanks-actions">
            <a href="{{ url('/') }}" class="btn btn-primary">Buat pesanan lagi</a>
            <a href="{{ url('/riwayat') }}" class="btn btn-ghost">Lihat riwayat</a>
            @if($waUrl = \App\Support\Kontak::whatsappUrl($pesanan ? 'Halo, saya ingin menanyakan pesanan '.$pesanan->no_pesanan.'.' : null))
                <a href="{{ $waUrl }}" class="btn btn-ghost" target="_blank" rel="noopener noreferrer">Tanya lewat WhatsApp</a>
            @endif
        </div>
    </div>
@endsection

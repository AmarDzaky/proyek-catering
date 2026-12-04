@extends('layouts.app')

@section('title', 'Riwayat Pesanan')
@section('content')
    <div class="pagehead">
        <h1>Riwayat Pesanan</h1>
        <div class="sub">Pesanan yang pernah Anda buat. Pemilik akan menghubungi Anda untuk konfirmasi.</div>
    </div>

    @forelse($pesanan as $p)
        <div class="card">
            <div class="detail-head">
                <h2 class="detail-no">{{ $p->no_pesanan }}</h2>
                <span class="hint">Dipesan {{ $p->created_at?->translatedFormat('j F Y') }}</span>
            </div>
            <dl class="info">
                <dt>Tanggal kirim</dt><dd>{{ $p->tanggal_kirim?->translatedFormat('l, j F Y') }}</dd>
                <dt>Alamat kirim</dt><dd>{{ $p->alamat_kirim }}</dd>
                <dt>Menu</dt>
                <dd>@foreach($p->detailPesanan as $d)<div>{{ $d->jumlah }} × {{ $d->menu?->nama_menu ?? 'Menu' }}</div>@endforeach</dd>
                @if($p->catatan)
                    <dt>Catatan</dt><dd>{{ $p->catatan }}</dd>
                @endif
                <dt>Total</dt><dd><strong>Rp{{ number_format($p->total_harga, 0, ',', '.') }}</strong></dd>
            </dl>
        </div>
    @empty
        <div class="card">
            <h3>Belum ada pesanan</h3>
            <p>Pesanan yang Anda buat akan muncul di sini.</p>
            <a href="{{ url('/') }}" class="btn btn-primary">Lihat menu & pesan</a>
        </div>
    @endforelse

    {{ $pesanan->links() }}
@endsection

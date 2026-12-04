@extends('layouts.app')

@section('title', 'Pesanan')
@section('content')
    <div class="pagehead">
        <div class="head-row">
            <div>
                <h1>Daftar Pesanan Harian</h1>
                <div class="sub">Semua pesanan pada tanggal terpilih, dalam satu halaman</div>
            </div>
            <div class="head-actions">
                <a href="{{ url('/pesanan/export') }}{{ $tanggal !== '' ? '?tanggal=' . urlencode($tanggal) : '' }}" class="btn btn-ghost">Ekspor CSV</a>
                <a href="{{ url('/pesanan/create') }}" class="btn btn-primary"><x-icon name="plus" :size="18" /> Buat pesanan</a>
            </div>
        </div>
    </div>

    <form class="filterbar" method="GET" action="{{ url('/pesanan') }}">
        <div class="field"><label for="f-tanggal">Tanggal kirim</label>
            <input id="f-tanggal" type="date" name="tanggal" value="{{ $tanggal }}">
        </div>
        <div class="field"><label for="f-status">Status</label>
            <select id="f-status" name="status">
                <option value="">Semua status</option>
                @foreach(\App\Enums\StatusPesanan::cases() as $s)
                    <option value="{{ $s->value }}" @selected($status === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="field field-grow"><label for="f-cari">Cari</label>
            <input id="f-cari" type="text" name="q" value="{{ $cari }}" placeholder="Nama pemesan / nomor pesanan…">
        </div>
        <button class="btn btn-ghost" type="submit">Terapkan</button>
    </form>

    <div class="table-card">
        <table class="t-cards">
            <thead><tr><th>No. Pesanan</th><th>Pemesan</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Bayar</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
                @forelse($pesanan as $p)
                    <tr>
                        <td class="no" data-label="No. Pesanan">{{ $p->no_pesanan }}</td>
                        <td data-label="Pemesan">{{ $p->nama_pemesan }}<div class="hint">{{ $p->no_hp }}</div></td>
                        <td class="nowrap" data-label="Tanggal">{{ $p->tanggal_kirim?->translatedFormat('d M') }}</td>
                        <td class="num" data-label="Total">Rp{{ number_format($p->total_harga, 0, ',', '.') }}</td>
                        <td data-label="Status">
                            @php $cls = $p->status->cssClass(); @endphp
                            <span class="tag {{ $cls }}"><span class="dot"></span>{{ $p->status->label() }}</span>
                        </td>
                        <td data-label="Bayar">
                            <span class="tag {{ $p->status_bayar->cssClass() }}">{{ $p->status_bayar->label() }}</span>
                        </td>
                        <td data-label="Aksi">
                            <div class="rowbtns">
                                <a href="{{ url('/pesanan/' . $p->id) }}" class="btn btn-ghost btn-sm">Lihat</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada pesanan untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt">{{ $pesanan->links() }}</div>
    </div>
@endsection

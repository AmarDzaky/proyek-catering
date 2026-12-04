@extends('layouts.app')

@section('title', 'Detail Pesanan')
@section('content')
    @php
        $cls = $pesanan->status->cssClass();
        $order = ['menunggu_konfirmasi','diproses','diantar','selesai'];
        $idx = array_search($pesanan->status->value, $order);
    @endphp

    <div class="card">
        <div class="detail-head">
            <h1 class="detail-no">{{ $pesanan->no_pesanan }}</h1>
            <div class="detail-tags">
                <span class="tag {{ $cls }}"><span class="dot"></span>{{ $pesanan->status->label() }}</span>
                <span class="tag {{ $pesanan->status_bayar->cssClass() }}">{{ $pesanan->status_bayar->label() }}</span>
            </div>
        </div>

        <dl class="info">
            <dt>Pemesan</dt><dd>{{ $pesanan->nama_pemesan }}</dd>
            <dt>Nomor HP</dt><dd>{{ $pesanan->no_hp }}</dd>
            <dt>Alamat kirim</dt><dd>{{ $pesanan->alamat_kirim }}</dd>
            <dt>Tanggal kirim</dt><dd>{{ $pesanan->tanggal_kirim?->translatedFormat('d F Y') }}</dd>
            <dt>Status pembayaran</dt><dd>{{ $pesanan->status_bayar->label() }} — bayar setelah diantar</dd>
            @if($pesanan->catatan)
                <dt class="info-note">Catatan</dt><dd class="info-note">{{ $pesanan->catatan }}</dd>
            @endif
        </dl>
    </div>

    <div class="card">
        <h2>Rincian Menu</h2>
        <div class="table-card">
        <table>
            <thead><tr><th>Menu</th><th>Jumlah</th><th class="text-right">Harga Satuan</th><th class="text-right">Subtotal</th></tr></thead>
            <tbody>
                @foreach($pesanan->detailPesanan as $d)
                    <tr>
                        <td>{{ $d->menu->nama_menu }}</td>
                        <td>{{ $d->jumlah }}</td>
                        <td class="num">Rp{{ number_format($d->harga_satuan, 0, ',', '.') }}</td>
                        <td class="num">Rp{{ number_format($d->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        <div class="total-bar">
            <span>Total harga</span>
            <strong>Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</strong>
        </div>
    </div>

    <div class="card">
        <h2>Ubah Status</h2>
        <div class="status-actions">
            <form class="status-form" method="POST" action="{{ url('/pesanan/' . $pesanan->id . '/status') }}">
                @csrf
                <div class="field"><label for="f-status-pesanan">Status pesanan</label>
                    <select id="f-status-pesanan" name="status">
                        @foreach(\App\Enums\StatusPesanan::cases() as $st)
                            <option value="{{ $st->value }}" @selected($pesanan->status === $st)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-primary btn-sm" type="submit">Simpan status</button>
            </form>
            <form class="pay-form" method="POST" action="{{ url('/pesanan/' . $pesanan->id . '/bayar') }}">
                @csrf
                @if($pesanan->status_bayar->value !== 'lunas' && (float) $pesanan->total_harga > 0)
                    <label class="check"><input type="checkbox" name="konfirmasi" value="1" required> Uang sudah diterima</label>
                @endif
                <button class="btn btn-ghost btn-sm" type="submit">{{ $pesanan->status_bayar->value === 'lunas' ? 'Tandai belum lunas' : 'Tandai lunas' }}</button>
            </form>
            <form class="delete-form" method="POST" action="{{ url('/pesanan/' . $pesanan->id) }}" data-confirm-title="Hapus pesanan ini?" data-confirm-action="Hapus pesanan" data-confirm="Pesanan {{ $pesanan->no_pesanan }} atas nama {{ $pesanan->nama_pemesan }} akan dihapus dari daftar.">
                @csrf @method('DELETE')
                <button class="btn btn-warn btn-sm" type="submit">Hapus</button>
            </form>
        </div>

        <h3 class="timeline-title">Perjalanan pesanan</h3>
        <ol class="timeline">
            @foreach($order as $i => $s)
                <li class="{{ $i < $idx ? 'is-done' : ($i === $idx ? 'is-current' : '') }}" @if($i === $idx) aria-current="step" @endif>
                    <span class="tl-mark" aria-hidden="true"></span>
                    <span class="tl-label">{{ \App\Enums\StatusPesanan::from($s)->label() }}</span>
                    <span class="tl-state">{{ $i < $idx ? 'tercapai' : ($i === $idx ? 'tahap saat ini' : 'belum') }}</span>
                </li>
            @endforeach
        </ol>
    </div>
@endsection

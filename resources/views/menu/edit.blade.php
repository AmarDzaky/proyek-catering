@extends('layouts.app')

@section('title', 'Edit Menu')
@section('content')
    <div class="pagehead">
        <h1>Edit Menu</h1>
        <div class="sub">Perbarui {{ $menu->nama_menu }}</div>
    </div>

    <div class="card card-narrow">
        <form method="POST" action="{{ url('/menu/' . $menu->id) }}">
            @csrf @method('PUT')
            <div class="field"><label for="nama_menu">Nama menu *</label><input id="nama_menu" type="text" name="nama_menu" maxlength="100" value="{{ \App\Support\Scalar::str(old('nama_menu', $menu->nama_menu)) }}" required></div>
            <div class="field"><label for="jenis">Jenis *</label>
                <select id="jenis" name="jenis" required>
                    <option value="harian" @selected(old('jenis', $menu->jenis) === 'harian')>Harian</option>
                    <option value="nasi_kotak" @selected(old('jenis', $menu->jenis) === 'nasi_kotak')>Nasi kotak</option>
                    <option value="tumpeng" @selected(old('jenis', $menu->jenis) === 'tumpeng')>Tumpeng</option>
                </select>
            </div>
            <div class="field"><label for="harga_satuan">Harga satuan (Rp) *</label><input id="harga_satuan" type="number" inputmode="numeric" name="harga_satuan" min="0" step="500" value="{{ \App\Support\Scalar::str(old('harga_satuan', $menu->harga_satuan)) }}" required></div>
            <div class="field"><label for="deskripsi">Keterangan singkat (opsional)</label><input id="deskripsi" type="text" name="deskripsi" maxlength="160" aria-describedby="deskripsi-hint" value="{{ \App\Support\Scalar::str(old('deskripsi', $menu->deskripsi)) }}"><div class="hint" id="deskripsi-hint">Tampil di kartu menu pelanggan, misalnya isi paket atau jumlah orang yang terlayani.</div></div>
            <label class="check-row">
                <input type="checkbox" name="tersedia" value="1" @checked($menu->tersedia)> Tersedia untuk dipesan
            </label>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ url('/menu') }}" class="btn btn-ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection

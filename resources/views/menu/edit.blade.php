@extends('layouts.app')

@section('title', 'Edit Menu')
@section('content')
    <div class="pagehead">
        <h1>Edit Menu</h1>
        <div class="sub">Perbarui {{ $menu->nama_menu }}</div>
    </div>

    <div class="card" style="max-width:640px">
        <form method="POST" action="{{ url('/menu/' . $menu->id) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="field"><label>Nama menu *</label><input type="text" name="nama_menu" value="{{ \App\Support\Scalar::str(old('nama_menu', $menu->nama_menu)) }}" required></div>
            <div class="field"><label>Jenis *</label>
                <select name="jenis" required>
                    <option value="harian" @selected(old('jenis', $menu->jenis) === 'harian')>Harian</option>
                    <option value="nasi_kotak" @selected(old('jenis', $menu->jenis) === 'nasi_kotak')>Nasi kotak</option>
                    <option value="tumpeng" @selected(old('jenis', $menu->jenis) === 'tumpeng')>Tumpeng</option>
                </select>
            </div>
            <div class="field"><label>Harga satuan (Rp) *</label><input type="number" name="harga_satuan" min="0" step="500" value="{{ \App\Support\Scalar::str(old('harga_satuan', $menu->harga_satuan)) }}" required></div>
            @if($menu->foto)
                <div class="field">
                    <label>Foto saat ini</label>
                    <div style="display:flex;gap:14px;align-items:center">
                        <img src="{{ url('/' . $menu->foto) }}" alt="Foto {{ $menu->nama_menu }}" style="width:120px;height:90px;object-fit:cover;border-radius:10px;border:1px solid var(--line)">
                        <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text-secondary)">
                            <input type="checkbox" name="hapus_foto" value="1" style="width:auto"> Hapus foto ini
                        </label>
                    </div>
                </div>
            @endif
            <div class="field">
                <label for="foto">{{ $menu->foto ? 'Ganti foto' : 'Foto makanan' }} (opsional, jpg/png/webp maks 2MB)</label>
                <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp"
                       style="padding:8px;background:var(--surface);border:1px solid var(--line);border-radius:var(--radius-sm);width:100%">
                <img id="fotoPreview" alt="Pratinjau foto menu" hidden
                     style="margin-top:10px;max-width:280px;max-height:180px;object-fit:cover;border-radius:10px;border:1px solid var(--line)">
            </div>
            <label style="display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--text-secondary);margin-bottom:18px">
                <input type="checkbox" name="tersedia" value="1" @checked($menu->tersedia) style="width:auto"> Tersedia untuk dipesan
            </label>
            <div style="display:flex;gap:10px">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ url('/menu') }}" class="btn btn-ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
document.getElementById('foto')?.addEventListener('change', e => {
    const file = e.target.files[0];
    const preview = document.getElementById('fotoPreview');
    if (file) {
        // CSP img-src hanya 'self' data:, jadi pakai FileReader (data URL), bukan blob:
        const reader = new FileReader();
        reader.onload = () => { preview.src = reader.result; preview.hidden = false; };
        reader.readAsDataURL(file);
    } else { preview.hidden = true; preview.src = ''; }
});
</script>
@endpush

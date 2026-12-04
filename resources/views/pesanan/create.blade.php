@extends('layouts.app')

@section('title', 'Buat Pesanan')
@section('content')
    @php
        // $publik: beranda pelanggan (etalase). Tamu hanya melihat etalase; formulir butuh akun.
        $bisaMemesan = ! $publik || (auth()->check() && auth()->user()->hasVerifiedEmail());
        $waUrl = $publik ? \App\Support\Kontak::whatsappUrl('Halo, saya ingin bertanya sebelum memesan.') : null;
        $pelanggan = $publik ? auth()->user() : null;
    @endphp
    @if($publik)
        @push('head')
            <link rel="stylesheet" href="{{ url('/css/storefront.css') }}?v={{ filemtime(public_path('css/storefront.css')) }}">
        @endpush
        @include('pesanan.storefront')
    @endif
    @if($bisaMemesan)
    <div class="pagehead {{ $publik ? 'storefront-form-title' : '' }}">
        <{{ $publik ? 'h2' : 'h1' }}>Buat Pesanan</{{ $publik ? 'h2' : 'h1' }}>
        <div class="sub">Isi data pemesan dan rincian menu — periksa ringkasan sebelum simpan</div>
    </div>

    <form method="POST" action="{{ $formAction }}" id="formPesanan" class="{{ $publik ? 'shop-order-form' : '' }}">
        @csrf

        <div class="card">
            <h2>1 · Data Pemesan</h2>
            <div class="grid2">
                <div class="field"><label for="nama_pemesan">Nama pemesan *</label><input id="nama_pemesan" type="text" name="nama_pemesan" autocomplete="name" maxlength="100" value="{{ \App\Support\Scalar::str(old('nama_pemesan', $pelanggan?->name)) }}" required></div>
                <div class="field"><label for="no_hp">Nomor HP *</label><input id="no_hp" type="tel" inputmode="tel" autocomplete="tel" maxlength="15" name="no_hp" value="{{ \App\Support\Scalar::str(old('no_hp', $pelanggan?->no_hp)) }}" required placeholder="08xxxxxxxxxx"></div>
            </div>
            <div class="field"><label for="alamat_kirim">Alamat kirim *</label><textarea id="alamat_kirim" name="alamat_kirim" rows="2" autocomplete="street-address" maxlength="500" required>{{ \App\Support\Scalar::str(old('alamat_kirim', $pelanggan?->alamat)) }}</textarea></div>
            <div class="grid2">
                <div class="field"><label for="tanggal_kirim">Tanggal kirim *</label><input id="tanggal_kirim" type="date" min="{{ now()->addDay()->format('Y-m-d') }}" name="tanggal_kirim" value="{{ \App\Support\Scalar::str(old('tanggal_kirim', now()->addDay()->format('Y-m-d'))) }}" aria-describedby="tanggalBaca" required><div class="hint tanggal-baca" id="tanggalBaca" aria-live="polite"></div></div>
                <div class="field"><label for="catatan">Catatan (opsional)</label><input id="catatan" type="text" name="catatan" value="{{ \App\Support\Scalar::str(old('catatan')) }}"></div>
            </div>
            <div class="hint">Tanggal kirim mulai besok.</div>
        </div>

        <div class="card">
            <h2>2 · Rincian Menu</h2>
            <div id="rows"></div>
            <button type="button" class="btn btn-ghost btn-sm" id="addRow"><x-icon name="plus" :size="16" /> Tambah item</button>

            <div class="total-bar">
                <span>Total harga pesanan</span>
                <strong id="grandTotal">Rp0</strong>
            </div>
        </div>

        <div class="card order-summary-card">
            <div class="confirm">
                <h3 class="confirm-title">Ringkasan — periksa sebelum {{ $publik ? 'kirim' : 'simpan' }}</h3>
                <div class="rowc"><span class="k">Pemesan</span><span class="v" id="sumName">—</span></div>
                <div class="rowc"><span class="k">Alamat kirim</span><span class="v" id="sumAlamat">—</span></div>
                <div class="rowc"><span class="k">Tanggal kirim</span><span class="v" id="sumTanggal">—</span></div>
                <div class="rowc"><span class="k">Rincian</span><span class="v" id="sumItems">—</span></div>
                <div class="rowc"><span class="k">Total</span><span class="v" id="sumTotal">Rp0</span></div>
            </div>
            @if($publik)
                <p class="submit-note">Pembayaran setelah pesanan diantar. Pemilik akan menghubungi nomor HP Anda untuk konfirmasi.@if($waUrl) Ada pertanyaan? <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer">Tanya lewat WhatsApp</a>.@endif</p>
            @endif
            <div class="form-actions form-actions-end">
                <button type="button" class="btn-link" id="resetForm">Kosongkan formulir</button>
                <button type="submit" class="btn btn-primary">{{ $publik ? 'Kirim pesanan' : 'Simpan Pesanan' }}</button>
            </div>
        </div>
    </form>

    @if($publik)
        <div class="order-bar" id="orderBar" role="region" aria-label="Ringkasan pesanan" hidden>
            <div class="order-bar-list" id="barList" hidden>
                <h3 class="order-bar-title">Pilihan Anda</h3>
                <ul id="barItems"></ul>
            </div>
            <button type="button" class="order-bar-info" id="barToggle" aria-expanded="false" aria-controls="barList">
                <strong id="barCount">0 porsi dipilih</strong>
                <span id="barTotal">Rp0</span>
                <span class="order-bar-hint">Lihat pilihan</span>
            </button>
            <a href="#formPesanan" class="btn btn-terra" id="barGo">Isi data pesanan <x-icon name="arrow-right" :size="18" /></a>
        </div>
    @endif
    @endif

@endsection

@if($bisaMemesan)
@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
const MENU = {{ Illuminate\Support\Js::from($menu->map(fn($m) => ['id'=>$m->id,'nama'=>$m->nama_menu,'harga' => floatval($m->harga_satuan)])) }};
// BUG-11: pulihkan item lama saat validasi gagal
const OLD_ITEMS = {{ Illuminate\Support\Js::from(old('items', [])) }};
const escapeHtml = value => String(value).replace(/[&<>"']/g, char => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[char]));
const fmt = n => 'Rp' + n.toLocaleString('id-ID');
// Ikon Lucide "x" (ISC) untuk tombol hapus baris yang dibuat lewat JS.
const ICON_X = '<svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18"/> <path d="m6 6 12 12"/></svg>';
let rowCount = 0;
let feedbackTimer;

// Umpan balik gerak: restart animasi class pada elemen yang baru berubah.
function replay(el, cls) {
    el.classList.remove(cls);
    void el.offsetWidth; // paksa reflow agar animasi benar-benar mulai ulang
    el.classList.add(cls);
}
function setText(el, text) {
    if (el.textContent === text) return;
    el.textContent = text;
    replay(el, 'tick');
}

// Tanggal dalam bahasa pembaca ("Jumat, 4 Desember 2026"), bukan 12/04/2026 yang ambigu.
function bacaTanggal(value) {
    if (!value) return '';
    const d = new Date(value + 'T00:00:00');
    return isNaN(d) ? value : d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
}

function rowHtml(state) {
    const i = rowCount++;
    state = state || {};
    let opts = '<option value="">— pilih menu —</option>';
    MENU.forEach(m => {
        opts += `<option value="${m.id}" data-harga="${m.harga}" ${String(m.id) === String(state.menu_id) ? 'selected' : ''}>${escapeHtml(m.nama)} — ${fmt(m.harga)}</option>`;
    });
    const jumlah = Math.max(1, parseInt(state.jumlah, 10) || 1);
    return `
      <div class="order-item" data-row="${i}">
        <div class="oi-menu">
          <select aria-label="Pilih menu" name="items[${i}][menu_id]" class="row-menu">${opts}</select>
        </div>
        <div class="oi-ctrl">
          <div class="oi-qty"><input aria-label="Jumlah porsi" type="number" inputmode="numeric" name="items[${i}][jumlah]" class="row-jumlah" min="1" max="200" value="${jumlah}"><span class="oi-unit" aria-hidden="true">porsi</span></div>
          <div class="oi-sub row-sub">Rp0</div>
          <button type="button" class="row-del btn btn-warn btn-sm" aria-label="Hapus baris menu">${ICON_X}</button>
        </div>
      </div>`;
}

function update() {
    let total = 0; let qtyTotal = 0; const lines = []; const items = [];
    document.querySelectorAll('#rows .order-item').forEach(r => {
        const sel = r.querySelector('.row-menu'); const jum = r.querySelector('.row-jumlah');
        const m = MENU.find(x => x.id == sel.value);
        if (m) {
            const j = Math.max(1, parseInt(jum.value) || 1);
            const sub = m.harga * j; total += sub; qtyTotal += j;
            r.querySelector('.row-sub').textContent = fmt(sub);
            lines.push(`${j} × ${m.nama} (${fmt(sub)})`);
            items.push({ nama: m.nama, j, sub });
        } else { r.querySelector('.row-sub').textContent = 'Rp0'; }
    });
    setText(document.getElementById('grandTotal'), fmt(total));
    setText(document.getElementById('sumTotal'), fmt(total));
    document.getElementById('sumItems').textContent = lines.length ? lines.join('\n') : '—';
    syncFields();
    updateCards();
    updateBar(qtyTotal, total, items);
}

// BUG-13: sinkronkan ringkasan dari nilai field saat ini
function syncFields() {
    const nameEl = document.querySelector('[name=nama_pemesan]');
    const alamatEl = document.querySelector('[name=alamat_kirim]');
    const tanggalEl = document.querySelector('[name=tanggal_kirim]');
    document.getElementById('sumName').textContent = nameEl.value || '—';
    document.getElementById('sumAlamat').textContent = alamatEl.value || '—';
    const tanggalBaca = bacaTanggal(tanggalEl.value);
    document.getElementById('sumTanggal').textContent = tanggalBaca || '—';
    document.getElementById('tanggalBaca').textContent = tanggalBaca;
}

function bindRow(row) {
    row.querySelector('.row-menu').addEventListener('change', update);
    row.querySelector('.row-jumlah').addEventListener('input', update);
    row.querySelector('.row-del').addEventListener('click', e => { e.target.closest('.order-item').remove(); update(); });
}

function addRow(state) {
    const wrap = document.getElementById('rows');
    wrap.insertAdjacentHTML('beforeend', rowHtml(state));
    const row = wrap.querySelector('.order-item:last-child');
    row.classList.add('is-new');
    row.addEventListener('animationend', () => row.classList.remove('is-new'), { once: true });
    bindRow(row);
    return row;
}

function initRows() {
    document.getElementById('rows').innerHTML = '';
    rowCount = 0;
    const previousItems = Object.values(OLD_ITEMS || {});
    if (previousItems.length) {
        previousItems.forEach(it => addRow(it));
    } else {
        addRow(null);
    }
}

document.getElementById('addRow').addEventListener('click', () => addRow(null));

// BUG-12: kosongkan semuanya (dengan konfirmasi) dan sinkronkan ulang
function resetForm() {
    ['nama_pemesan', 'no_hp', 'alamat_kirim', 'catatan'].forEach(n => { document.querySelector(`[name=${n}]`).value = ''; });
    const tanggal = document.querySelector('[name=tanggal_kirim]');
    tanggal.value = tanggal.min; // kembali ke besok, bukan kosong
    document.getElementById('rows').replaceChildren();
    rowCount = 0;
    addRow(null);
    update();
}
document.getElementById('resetForm').addEventListener('click', () => {
    window.askConfirm({
        title: 'Kosongkan formulir?',
        message: 'Semua isian dan menu yang sudah dipilih akan dihapus.',
        action: 'Kosongkan',
        onConfirm: resetForm,
    });
});

['nama_pemesan','no_hp','alamat_kirim','tanggal_kirim','catatan'].forEach(n => {
    const el = document.querySelector(`[name=${n}]`);
    if (el) el.addEventListener('input', syncFields);
});

document.querySelectorAll('.add-menu').forEach(button => {
    button.addEventListener('click', () => {
        const menuId = button.dataset.menuId;
        const item = MENU.find(m => String(m.id) === menuId);
        if (!item) return;
        const rows = [...document.querySelectorAll('#rows .order-item')];
        let row = rows.find(r => r.querySelector('.row-menu').value === menuId);
        if (row) {
            const quantity = row.querySelector('.row-jumlah');
            quantity.value = (parseInt(quantity.value, 10) || 1) + 1;
        } else {
            row = rows.find(r => !r.querySelector('.row-menu').value);
            if (row) row.querySelector('.row-menu').value = menuId;
            else row = addRow({menu_id: menuId, jumlah: 1});
        }
        update();
        replay(row, 'row-flash');
        const feedback = document.getElementById('menu-feedback');
        if (feedback) {
            feedback.textContent = `${item.nama} ditambahkan. Atur porsi di formulir pesanan.`;
            feedback.classList.add('is-visible');
            clearTimeout(feedbackTimer);
            feedbackTimer = setTimeout(() => { feedback.classList.remove('is-visible'); }, 4000);
        }
        replay(button, 'menu-added');
        const stepper = button.parentElement.querySelector('.qty-stepper');
        if (stepper) stepper.querySelector('[data-step="1"]').focus();
    });
});

// ---- stepper jumlah pada kartu menu ----
function rowsFor(menuId) {
    return [...document.querySelectorAll('#rows .order-item')].filter(r => r.querySelector('.row-menu').value === String(menuId));
}
function changeQty(menuId, delta) {
    const matches = rowsFor(menuId);
    if (delta > 0) {
        if (!matches.length) return null;
        const q = matches[0].querySelector('.row-jumlah');
        q.value = Math.min(200, (parseInt(q.value, 10) || 1) + 1);
        return matches[0];
    }
    const row = matches[matches.length - 1];
    if (!row) return null;
    const q = row.querySelector('.row-jumlah');
    const current = parseInt(q.value, 10) || 1;
    if (current > 1) { q.value = current - 1; return row; }
    if (document.querySelectorAll('#rows .order-item').length > 1) row.remove();
    else { row.querySelector('.row-menu').value = ''; q.value = 1; }
    return null;
}
function qtyFor(menuId) {
    return rowsFor(menuId).reduce((sum, r) => sum + Math.max(1, parseInt(r.querySelector('.row-jumlah').value, 10) || 1), 0);
}
function updateCards() {
    document.querySelectorAll('.qty-stepper').forEach(stepper => {
        const qty = qtyFor(stepper.dataset.menuId);
        stepper.hidden = qty === 0;
        stepper.querySelector('.step-qty').value = qty;
        const add = stepper.parentElement.querySelector('.add-menu');
        if (add) add.hidden = qty > 0;
    });
}
document.querySelectorAll('.step-qty').forEach(input => {
    input.addEventListener('change', () => {
        const id = input.closest('.qty-stepper').dataset.menuId;
        const matches = rowsFor(id);
        const wanted = parseInt(input.value, 10);
        if (!wanted || wanted < 1 || !matches.length) { updateCards(); return; } // kosong/0: kembalikan angka (gunakan tombol − untuk menghapus)
        const target = Math.min(200, wanted);
        const first = matches[0].querySelector('.row-jumlah');
        first.value = Math.max(1, (parseInt(first.value, 10) || 1) + (target - qtyFor(id)));
        update();
        replay(matches[0], 'row-flash');
    });
});
document.querySelectorAll('.qty-stepper').forEach(stepper => {
    stepper.addEventListener('click', event => {
        const btn = event.target.closest('[data-step]');
        if (!btn) return;
        const row = changeQty(stepper.dataset.menuId, parseInt(btn.dataset.step, 10));
        update();
        if (row) replay(row, 'row-flash');
        if (stepper.hidden) stepper.parentElement.querySelector('.add-menu').focus();
    });
});

// ---- bilah pesanan yang menempel (hanya halaman pelanggan) ----
const orderBar = document.getElementById('orderBar');
const barState = { has: false, formVisible: false };
function applyBar() {
    if (!orderBar) return;
    const show = barState.has && !barState.formVisible;
    orderBar.hidden = !show;
    document.body.classList.toggle('has-bar', show);
    if (!show) setBarList(false);
}
function setBarList(open) {
    const list = document.getElementById('barList');
    const toggle = document.getElementById('barToggle');
    if (!list) return;
    list.hidden = !open;
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.querySelector('.order-bar-hint').textContent = open ? 'Tutup pilihan' : 'Lihat pilihan';
}
function updateBar(qty, total, items) {
    if (!orderBar) return;
    document.getElementById('barCount').textContent = `${qty} porsi dipilih`;
    document.getElementById('barTotal').textContent = fmt(total);
    document.getElementById('barItems').replaceChildren(...(items || []).map(it => {
        const li = document.createElement('li');
        const name = document.createElement('span');
        name.textContent = `${it.j} × ${it.nama}`;
        const price = document.createElement('span');
        price.textContent = fmt(it.sub);
        li.append(name, price);
        return li;
    }));
    barState.has = qty > 0;
    applyBar();
}
if (orderBar) {
    document.getElementById('barToggle').addEventListener('click', () => setBarList(document.getElementById('barList').hidden));
    document.getElementById('barGo').addEventListener('click', () => setBarList(false));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') setBarList(false); });
    document.addEventListener('click', e => {
        if (!orderBar.contains(e.target)) setBarList(false);
    });
}
if (orderBar && 'IntersectionObserver' in window) {
    new IntersectionObserver(entries => {
        barState.formVisible = entries[0].isIntersecting;
        applyBar();
    }, { rootMargin: '0px 0px -20% 0px' }).observe(document.getElementById('formPesanan'));
}

initRows();
update();
</script>
@endpush
@endif

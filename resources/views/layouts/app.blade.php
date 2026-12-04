<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="only light">
    <meta name="theme-color" content="#1f4d3d">
    <meta name="description" content="Aplikasi pencatatan pesanan usaha catering">
    <link rel="manifest" href="{{ url('/manifest.json') }}">
    <link rel="icon" href="{{ url('/icons/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ url('/icons/icon-192.png') }}">
    <link rel="stylesheet" href="{{ url('/css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <title>@yield('title', 'CateringKu') — CateringKu</title>
    @stack('head')
</head>
<body>
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>
    <header class="appbar">
        <a class="brand" href="{{ url('/') }}">
            @include('layouts.brand-mark')
            <span>CateringKu</span>
        </a>
        @auth
        @if(auth()->user()->isAdmin())
        <nav class="nav" aria-label="Navigasi utama">
            <a href="{{ url('/dashboard') }}" class="{{ request()->is('dashboard*') ? 'active' : '' }}">Dashboard</a>
            <a href="{{ url('/pesanan') }}" class="{{ request()->is('pesanan*') ? 'active' : '' }}">Pesanan</a>
            <a href="{{ url('/menu') }}" class="{{ request()->is('menu*') ? 'active' : '' }}">Menu</a>
            <a href="{{ url('/laporan/porsi') }}" class="{{ request()->is('laporan*') ? 'active' : '' }}">Laporan</a>
            <a href="{{ url('/keamanan') }}" class="{{ request()->is('keamanan*') ? 'active' : '' }}">Keamanan</a>
        </nav>
        @else
        <nav class="nav" aria-label="Navigasi pelanggan">
            <a href="{{ url('/') }}" class="{{ request()->is('/') || request()->is('pesan*') ? 'active' : '' }}">Pesan</a>
            <a href="{{ url('/riwayat') }}" class="{{ request()->is('riwayat*') ? 'active' : '' }}">Riwayat</a>
            <a href="{{ url('/profil') }}" class="{{ request()->is('profil*') ? 'active' : '' }}">Profil</a>
        </nav>
        @endif
        @endauth
        <div class="appbar-actions">
            @auth
            <span class="admin">
                <x-icon name="user" :size="15" />
                {{ auth()->user()->name }}
            </span>
            <form class="inline-form" method="POST" action="{{ url('/logout') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-logout">Keluar</button>
            </form>
            @else
            <a href="{{ url('/login') }}" class="btn btn-sm btn-logout">Masuk</a>
            @endauth
        </div>
    </header>

    <main class="wrap" id="main-content" tabindex="-1">
        @if($errors->any())
            <div class="alert alert-err" role="alert">
                <x-icon name="circle-x" :size="20" class="alert-icon" />
                <div>
                    <strong>Periksa kembali isian:</strong>
                    <ul class="list">
                        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="app-footer">
        @auth
            @if(auth()->user()->isAdmin())
                <span><strong>CateringKu</strong> · Kelola pesanan, sajikan kebahagiaan.</span>
                <span>Ruang kerja usaha catering Anda</span>
            @else
                <span><strong>CateringKu</strong> · Nasi kotak, nasi lauk, dan tumpeng untuk acara Anda.</span>
            @endif
        @else
            <span><strong>CateringKu</strong> · Nasi kotak, nasi lauk, dan tumpeng untuk acara Anda.</span>
            <a href="{{ url('/daftar') }}">Daftar akun pelanggan</a>
        @endauth
    </footer>

    @if(session('ok') || session('err'))
        <div class="toasts">
            @if(session('ok'))
                <div class="toast toast-ok" role="status">
                    <span class="toast-icon" aria-hidden="true"><x-icon name="check" :size="18" /></span>
                    <p class="toast-text">{{ session('ok') }}</p>
                    <button type="button" class="toast-close" aria-label="Tutup notifikasi"><x-icon name="x" :size="16" /></button>
                </div>
            @endif
            @if(session('err'))
                <div class="toast toast-err" role="alert">
                    <span class="toast-icon" aria-hidden="true"><x-icon name="circle-x" :size="18" /></span>
                    <p class="toast-text">{{ session('err') }}</p>
                    <button type="button" class="toast-close" aria-label="Tutup notifikasi"><x-icon name="x" :size="16" /></button>
                </div>
            @endif
        </div>
    @endif

    <dialog id="confirm-dialog" class="confirm-dialog" aria-labelledby="confirm-title" aria-describedby="confirm-message">
        <form method="dialog" class="confirm-box">
            <div class="confirm-icon" aria-hidden="true">
                <x-icon name="trash" :size="22" />
            </div>
            <h2 id="confirm-title">Hapus data ini?</h2>
            <p id="confirm-message"></p>
            <div class="confirm-actions">
                <button type="submit" value="cancel" class="btn btn-ghost" autofocus>Batal</button>
                <button type="submit" value="ok" class="btn btn-danger" id="confirm-ok">Hapus</button>
            </div>
        </form>
    </dialog>

    <script nonce="{{ $cspNonce ?? '' }}">
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js'));
        }

        // Konfirmasi aksi destruktif lewat dialog kustom (<dialog>). Atribut
        // onsubmit inline diblokir CSP, jadi listener dipasang dari skrip ber-nonce.
        const confirmDialog = document.getElementById('confirm-dialog');
        let pendingAction = null;
        let opener = null;

        // opts: { title, message, action, form } atau { ..., onConfirm }
        function askConfirm(opts) {
            const run = typeof opts.onConfirm === 'function'
                ? opts.onConfirm
                : () => { opts.form.dataset.confirmed = '1'; opts.form.requestSubmit(); };
            if (!confirmDialog || typeof confirmDialog.showModal !== 'function') {
                if (window.confirm(opts.message)) run();
                return;
            }
            pendingAction = run;
            opener = document.activeElement;
            document.getElementById('confirm-title').textContent = opts.title || 'Hapus data ini?';
            document.getElementById('confirm-message').textContent = opts.message;
            document.getElementById('confirm-ok').textContent = opts.action || 'Hapus';
            confirmDialog.showModal();
        }
        window.askConfirm = askConfirm;

        if (confirmDialog) {
            confirmDialog.addEventListener('close', () => {
                const run = pendingAction;
                const accepted = confirmDialog.returnValue === 'ok';
                pendingAction = null;
                confirmDialog.returnValue = '';
                if (accepted && run) {
                    run();
                } else if (opener && opener.isConnected) {
                    opener.focus();
                }
            });
            // Klik di luar kotak dialog = batal.
            confirmDialog.addEventListener('click', (event) => {
                if (event.target === confirmDialog) confirmDialog.close('cancel');
            });
        }

        // Notifikasi: tutup manual, hilang otomatis lewat CSS (jeda saat disorot/difokus).
        document.addEventListener('click', (event) => {
            const close = event.target.closest('.toast-close');
            if (!close) return;
            const toast = close.closest('.toast');
            toast.classList.add('is-leaving');
            setTimeout(() => toast.remove(), 160);
        });
        document.addEventListener('animationend', (event) => {
            if (event.animationName === 'toast-out') event.target.remove();
        });

        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (form.closest('dialog')) return;
            if (form.dataset.confirm && form.dataset.confirmed !== '1') {
                event.preventDefault();
                askConfirm({ form, message: form.dataset.confirm, title: form.dataset.confirmTitle, action: form.dataset.confirmAction });
                return;
            }
            // Cegah kirim ganda: tombol submit dinonaktifkan setelah pengiriman pertama.
            if (event.defaultPrevented) return;
            const target = event.target;
            if (target.dataset.submitted === '1') {
                event.preventDefault();
                return;
            }
            target.dataset.submitted = '1';
            setTimeout(() => target.querySelectorAll('button[type=submit]').forEach(b => { b.disabled = true; }), 0);
        });
        // Halaman dari cache back/forward: pulihkan tombol agar bisa dipakai lagi.
        window.addEventListener('pageshow', (event) => {
            if (!event.persisted) return;
            document.querySelectorAll('form[data-submitted]').forEach(f => {
                delete f.dataset.submitted;
                f.querySelectorAll('button[type=submit]').forEach(b => { b.disabled = false; });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>

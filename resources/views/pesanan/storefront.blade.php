@php $waUrl = \App\Support\Kontak::whatsappUrl('Halo, saya ingin bertanya tentang pesanan catering.'); @endphp
<div class="storefront">
    <nav class="shop-links" aria-label="Jelajahi catering">
        <a href="#pilihan-menu">Pilihan menu</a><a href="#cara-pesan">Cara pesan</a>@if($waUrl)<a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>@endif
    </nav>
    <section class="food-hero" aria-labelledby="hero-title">
        <div class="food-hero-copy">
            <span class="eyebrow">Dari pilihan menu, jadi momen bersama</span>
            <h1 id="hero-title">Meja penuh rasa.<br><em>Momen penuh cerita.</em></h1>
            <p>Nasi kotak, nasi lauk, dan tumpeng untuk rapat, kumpul keluarga, atau acara Anda. Pilih menu, atur porsi, dan tentukan tanggal kirim dalam satu pesanan.</p>
            @if($bisaMemesan)
                <div class="hero-actions"><a href="#pilihan-menu" class="btn btn-terra">Lihat menu & pesan <x-icon name="arrow-down" :size="18" /></a><a href="#formPesanan" class="shop-text-link">Langsung isi pesanan <x-icon name="arrow-right" :size="16" /></a></div>
            @else
                <div class="hero-actions"><a href="#pilihan-menu" class="btn btn-terra">Lihat menu <x-icon name="arrow-down" :size="18" /></a><a href="{{ url('/daftar') }}" class="shop-text-link">Daftar untuk memesan <x-icon name="arrow-right" :size="16" /></a></div>
            @endif
            <div class="hero-note"><x-icon name="calendar-clock" :size="20" /> Rencanakan hari ini. Tanggal kirim mulai besok.</div>
        </div>
        <figure class="food-hero-photo"><picture><source type="image/webp" srcset="{{ url('/images/rice-table.webp') }}"><img src="{{ url('/images/rice-table.jpg') }}" alt="Ilustrasi sajian nasi dengan aneka pelengkap" width="1000" height="665" fetchpriority="high" decoding="async"></picture><figcaption>Selera berbeda, satu meja bersama.<small>Foto ilustrasi, bukan foto menu aktual.</small></figcaption><span class="food-stamp" aria-hidden="true">PESAN<br>MUDAH<br>ONLINE</span></figure>
    </section>
    <section class="shop-section" id="pilihan-menu" aria-labelledby="menu-heading">
        <div class="shop-section-head"><div><span class="eyebrow">Temukan selera Anda</span><h2 id="menu-heading">Pilihan dari dapur kami.</h2></div><p>Harga per porsi sesuai katalog.<br>@if($bisaMemesan) Tambahkan pilihan langsung ke formulir.@else Masuk atau daftar untuk mulai memesan.@endif</p></div>
        @php
            $grup = [
                'harian' => ['Lauk dan nasi satuan', 'porsi'],
                'nasi_kotak' => ['Nasi kotak', 'kotak'],
                'tumpeng' => ['Tumpeng', 'tumpeng'],
            ];
            $menuPerJenis = $menu->groupBy('jenis');
        @endphp
        @if($menu->isEmpty())
            <div class="card"><h3>Menu sedang disiapkan</h3><p>Belum ada menu tersedia. Silakan kembali lagi untuk melihat pilihan terbaru.</p></div>
        @endif
        @foreach($grup as $jenis => $info)
            @continue(! isset($menuPerJenis[$jenis]))
            <section class="menu-group" aria-labelledby="grup-{{ $jenis }}">
                <h3 class="menu-group-title" id="grup-{{ $jenis }}">{{ $info[0] }}</h3>
                <div class="food-menu-grid">
                    @foreach($menuPerJenis[$jenis] as $pilihan)
                        @php
                            $imageKey = config('catering.menu_images.' . mb_strtolower(trim($pilihan->nama_menu)));
                            $image = $imageKey ? config('catering.image_credits.' . $imageKey) : null;
                        @endphp
                        <article class="food-menu-card">
                            <div class="food-menu-image">
                                @if($image)
                                    <picture><source type="image/webp" srcset="{{ url('/images/' . preg_replace('/\.jpg$/', '.webp', $image['file'])) }}"><img src="{{ url('/images/' . $image['file']) }}" alt="Referensi {{ $pilihan->nama_menu }}: {{ $image['title'] }}" loading="lazy" decoding="async" width="800" height="533"></picture>
                                    <span>Referensi sajian</span>
                                @else
                                    <div class="menu-photo-placeholder">@include('layouts.brand-mark')<span>Foto menu segera hadir</span></div>
                                @endif
                            </div>
                            <div class="food-menu-content">
                                <h4>{{ $pilihan->nama_menu }}</h4>
                                @if($pilihan->deskripsi)<p class="food-menu-desc">{{ $pilihan->deskripsi }}</p>@endif
                                <div class="food-menu-bottom">
                                    <div><strong>Rp{{ number_format($pilihan->harga_satuan, 0, ',', '.') }}</strong><small>/ {{ $info[1] }}</small></div>
                                    @if($bisaMemesan)
                                    <button type="button" class="btn btn-ghost btn-sm add-menu" data-menu-id="{{ $pilihan->id }}" aria-label="Tambah {{ $pilihan->nama_menu }} ke pesanan"><x-icon name="plus" :size="16" /> Tambah</button>
                                    <div class="qty-stepper" data-menu-id="{{ $pilihan->id }}" role="group" aria-label="Jumlah {{ $pilihan->nama_menu }}" hidden>
                                        <button type="button" class="step-btn" data-step="-1" aria-label="Kurangi {{ $pilihan->nama_menu }}"><x-icon name="minus" :size="18" /></button>
                                        <input type="number" class="step-qty" min="1" max="200" inputmode="numeric" value="0" aria-label="Jumlah {{ $pilihan->nama_menu }}">
                                        <button type="button" class="step-btn" data-step="1" aria-label="Tambah {{ $pilihan->nama_menu }}"><x-icon name="plus" :size="18" /></button>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
        <p class="shop-disclaimer">Foto referensi sesuai jenis hidangan, bukan produk asli CateringKu. Untuk paket kotak, foto dapat menampilkan lauk utamanya; penyajian aktual dikonfirmasi pemilik.</p>
        <details class="photo-credits"><summary>Sumber & lisensi foto</summary><ul>@foreach(config('catering.image_credits', []) as $credit)<li><a href="{{ $credit['source'] }}" target="_blank" rel="noopener noreferrer">{{ $credit['title'] }}</a> — {{ $credit['author'] }} · <a href="{{ $credit['license_url'] }}" target="_blank" rel="noopener noreferrer">{{ $credit['license'] }}</a>. Ditampilkan dengan crop untuk kartu menu.</li>@endforeach</ul></details>
        <div id="menu-feedback" class="menu-feedback" role="status" aria-live="polite"></div>
    </section>
    <section class="shop-section steps-strip" id="cara-pesan" aria-labelledby="steps-title">
        <h2 class="steps-title" id="steps-title">Cara pesan</h2>
        <ol class="steps-inline">
            <li><b>1</b> Daftar atau masuk ke akun Anda</li>
            <li><b>2</b> Pilih menu, porsi, dan tanggal kirim</li>
            <li><b>3</b> Tunggu konfirmasi dari pemilik</li>
        </ol>
    </section>
    @if(count(config('catering.testimonials', [])))
        <section class="shop-section" aria-labelledby="reviews-heading"><span class="eyebrow">Cerita dari pelanggan</span><h2 id="reviews-heading">Setelah meja kembali kosong.</h2><div class="occasion-grid">@foreach(config('catering.testimonials', []) as $review)<blockquote><p>“{{ $review['quote'] }}”</p><cite>{{ $review['name'] }}</cite></blockquote>@endforeach</div></section>
    @endif
    @if(! auth()->check())
        <section class="card" aria-labelledby="masuk-title">
            <span class="eyebrow">Selangkah menuju acara Anda</span>
            <h2 id="masuk-title">Masuk untuk memesan.</h2>
            <p>Pelanggan baru perlu mendaftar sekali dengan nama, email, nomor HP, dan alamat rumah. Setelah itu Anda bisa memilih menu dan membuat pesanan.</p>
            <div class="hero-actions"><a href="{{ url('/daftar') }}" class="btn btn-terra">Daftar akun <x-icon name="arrow-right" :size="18" /></a><a href="{{ url('/login') }}" class="btn btn-ghost">Saya sudah punya akun</a></div>
        </section>
    @elseif(! $bisaMemesan)
        <section class="card" aria-labelledby="verifikasi-title">
            <span class="eyebrow">Satu langkah lagi</span>
            <h2 id="verifikasi-title">Verifikasi email Anda untuk memesan.</h2>
            <p>Kami sudah mengirim tautan verifikasi ke <strong>{{ auth()->user()->email }}</strong>. Klik tautan itu, lalu kembali ke halaman ini.</p>
            <div class="hero-actions"><a href="{{ url('/email/verify') }}" class="btn btn-terra">Kirim ulang email verifikasi <x-icon name="arrow-right" :size="18" /></a></div>
        </section>
    @else
    <div class="shop-section-head order-heading"><div><span class="eyebrow">Selangkah menuju acara Anda</span><h2>Susun pesanan Anda.</h2></div><p>Periksa kembali rincian sebelum menyimpan.<br>Pesanan tetap memerlukan konfirmasi pemilik.</p></div>
    @endif
    <aside class="before-order" aria-labelledby="before-order-title">
        <h3 id="before-order-title">Sebelum memesan</h3>
        <ul>
            <li>Pesan paling lambat H-1, yaitu sehari sebelum tanggal kirim. Tanggal kirim terdekat adalah besok.</li>
            <li>Pesanan Anda tercatat sebagai menunggu konfirmasi. Pemilik akan menghubungi nomor HP yang Anda isi.</li>
            <li>Pembayaran dilakukan setelah pesanan diantar.</li>
            @foreach(\App\Support\Kontak::info() as $nama => $nilai)
                <li><span><strong>{{ $nama }}:</strong> {{ $nilai }}</span></li>
            @endforeach
        </ul>
        @if($waUrl)
            <a href="{{ $waUrl }}" class="btn btn-ghost" target="_blank" rel="noopener noreferrer">Tanya lewat WhatsApp</a>
        @endif
    </aside>
</div>

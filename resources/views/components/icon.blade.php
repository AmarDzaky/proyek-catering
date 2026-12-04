{{-- Ikon dari Lucide (https://lucide.dev), lisensi ISC. Dipakai inline agar sesuai CSP dan tanpa permintaan jaringan. --}}
@props(['name', 'size' => 20])
@php
    $paths = [
        'clipboard-list' => '<rect width="8" height="4" x="8" y="2" rx="1" ry="1"/> <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/> <path d="M12 11h4"/> <path d="M12 16h4"/> <path d="M8 11h.01"/> <path d="M8 16h.01"/>',
        'banknote' => '<rect width="20" height="12" x="2" y="6" rx="2"/> <circle cx="12" cy="12" r="2"/> <path d="M6 12h.01M18 12h.01"/>',
        'hourglass' => '<path d="M5 22h14"/> <path d="M5 2h14"/> <path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22"/> <path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"/>',
        'x' => '<path d="M18 6 6 18"/> <path d="m6 6 12 12"/>',
        'arrow-up-right' => '<path d="M7 7h10v10"/> <path d="M7 17 17 7"/>',
        'arrow-right' => '<path d="M5 12h14"/> <path d="m12 5 7 7-7 7"/>',
        'arrow-down' => '<path d="M12 5v14"/> <path d="m19 12-7 7-7-7"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'minus' => '<path d="M5 12h14"/>',
        'plus' => '<path d="M5 12h14"/> <path d="M12 5v14"/>',
        'calendar-clock' => '<path d="M16 2v3"/> <path d="M17 15.5v1.7l1 .625"/> <path d="M21 8.936V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h3.935"/> <path d="M3 9h9.873"/> <path d="M8 2v3"/> <circle cx="17" cy="17" r="5"/>',
        'trash' => '<path d="M10 11v6"/> <path d="M14 11v6"/> <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/> <path d="M3 6h18"/> <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'circle-x' => '<circle cx="12" cy="12" r="10"/> <path d="m15 9-6 6"/> <path d="m9 9 6 6"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/> <circle cx="12" cy="7" r="4"/>',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'icon']) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $paths[$name] ?? '' !!}</svg>

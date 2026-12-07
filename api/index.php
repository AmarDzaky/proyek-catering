<?php

// Entry point Vercel: semua request yang tidak ketemu file statis
// diteruskan ke front controller Laravel (public/index.php).
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Sajikan aset statis dari public/ (css, images, icons, manifest, sw.js)
// secara langsung agar rewrite ke Laravel tidak membuatnya 404.
$staticFile = __DIR__ . '/../public' . $uri;
if ($uri !== '/' && is_file($staticFile) && ! str_ends_with($uri, '.php')) {
    $types = [
        'css' => 'text/css',
        'js' => 'application/javascript',
        'json' => 'application/json',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        'webp' => 'image/webp',
        'woff2' => 'font/woff2',
        'txt' => 'text/plain',
    ];
    $ext = strtolower(pathinfo($staticFile, PATHINFO_EXTENSION));
    header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
    readfile($staticFile);
    exit;
}

require __DIR__ . '/../public/index.php';

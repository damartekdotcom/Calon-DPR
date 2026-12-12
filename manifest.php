<?php
declare(strict_types=1);
require __DIR__ . '/inc/app.php';
header('Content-Type: application/manifest+json; charset=utf-8');
echo json_encode([
    'name' => atur('nama'),
    'short_name' => mb_substr(atur('nama'), 0, 12),
    'start_url' => './index.php',
    'display' => 'standalone',
    'background_color' => '#ffffff',
    'theme_color' => warna(),
    'icons' => [['src' => 'assets/ikon-192.png', 'sizes' => '192x192', 'type' => 'image/png']],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

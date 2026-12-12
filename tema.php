<?php
declare(strict_types=1);
require __DIR__ . '/inc/app.php';
header('Content-Type: text/css; charset=utf-8');
header('Cache-Control: public, max-age=86400');
echo ':root{--utama:' . warna() . '}';

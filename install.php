<?php
/** Buat akun admin pertama. Hanya bisa dipakai saat belum ada pengguna. HAPUS file ini setelah berhasil. */
declare(strict_types=1);
require __DIR__ . '/inc/app.php';
header('X-Robots-Tag: noindex');

$ada = (int)q('SELECT COUNT(*) FROM pengguna')->fetchColumn();
if ($ada > 0) {
    http_response_code(403);
    exit('Admin sudah ada. Hapus file install.php dari server.');
}
$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $kode = is_string($_POST['kode'] ?? null) ? $_POST['kode'] : '';
    $email = mb_strtolower(teks('email', 190));
    $sandi = is_string($_POST['sandi'] ?? null) ? $_POST['sandi'] : '';
    if (!batas('install', 5, 900)) {
        $galat = 'Terlalu banyak percobaan.';
    } elseif (str_starts_with((string)$CFG['kode_install'], 'GANTI') || !hash_equals((string)$CFG['kode_install'], $kode)) {
        $galat = 'Kode install salah, atau belum diganti di inc/config.php.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($sandi) < 12) {
        $galat = 'Isi email yang benar dan sandi minimal 12 karakter.';
    } else {
        q('INSERT INTO pengguna (nama, email, sandi_hash, peran, aktif, dibuat) VALUES (?,?,?,?,1,?)', [teks('nama', 100) ?: 'Admin', $email, password_hash($sandi, PASSWORD_DEFAULT), 'admin', sekarang()]);
        exit('Admin dibuat. SEKARANG HAPUS install.php dari server, lalu buka admin/login.php');
    }
}
?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Install</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"><link rel="stylesheet" href="assets/app.css"></head>
<body class="p-3"><form method="post" class="panel login-box">
<h1 class="h4">Buat admin pertama</h1>
<?php if ($galat): ?><div class="alert alert-danger"><?= e($galat) ?></div><?php endif; ?>
<?= csrf_field() ?>
<label class="form-label" for="kode">Kode install (dari inc/config.php)</label><input class="form-control" id="kode" name="kode" type="password" required>
<label class="form-label" for="nama">Nama</label><input class="form-control" id="nama" name="nama">
<label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" required>
<label class="form-label" for="sandi">Sandi (minimal 12 karakter)</label><input class="form-control" id="sandi" name="sandi" type="password" minlength="12" required>
<button class="btn btn-primary mt-3 w-100">Buat admin</button></form></body></html>

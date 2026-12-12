<?php
/** Bagian bersama panel admin. */
declare(strict_types=1);
require dirname(__DIR__) . '/inc/app.php';
$URL_DASAR = '..';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

function admin_kepala(string $judul, string $aktif, ?array $u): void
{
    $menu = [
        'index.php' => ['speedometer2', 'Ringkasan'],
        'aspirasi.php' => ['chat-heart', 'Aspirasi'],
        'konten.php?t=kegiatan' => ['camera-reels', 'Kegiatan'],
        'konten.php?t=agenda' => ['calendar2-week', 'Agenda'],
        'konten.php?t=capaian' => ['trophy', 'Capaian'],
        'konten.php?t=program' => ['lightbulb', 'Program'],
        'konten.php?t=misi' => ['compass', 'Misi'],
        'pengaturan.php' => ['gear', 'Pengaturan'],
        'pengguna.php' => ['people', 'Tim'],
        'akun.php' => ['key', 'Sandi saya'],
    ];
    ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($judul) ?> | Panel tim</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/app.css?v=<?= APP_VERSI ?>">
<link rel="stylesheet" href="../tema.php?v=<?= e(substr(md5(warna()), 0, 6)) ?>">
</head>
<body class="admin">
<header class="atas">
  <div class="wrap atas-in">
    <a class="merek" href="index.php"><i class="bi bi-shield-lock-fill"></i><span>Panel tim</span></a>
    <?php if ($u): ?><span class="kecil text-white-50"><?= e($u['nama']) ?> (<?= e($u['peran']) ?>) &middot; <a class="text-white" href="keluar.php">Keluar</a></span><?php endif; ?>
  </div>
</header>
<?php if ($u): ?>
<nav class="wrap admin-menu" aria-label="Menu admin">
  <?php foreach ($menu as $href => [$ikon, $label]):
      if (in_array($href, ['pengaturan.php', 'pengguna.php'], true) && $u['peran'] !== 'admin') continue; ?>
    <a href="<?= e($href) ?>"<?= $href === $aktif ? ' class="aktif"' : '' ?>><i class="bi bi-<?= e($ikon) ?>"></i> <?= e($label) ?></a>
  <?php endforeach; ?>
  <a href="../index.php" target="_blank"><i class="bi bi-box-arrow-up-right"></i> Lihat situs</a>
</nav>
<?php endif; ?>
<main class="wrap isi">
<?php if ($f = flash()): ?><div class="alert alert-success" role="status"><?= e($f) ?></div><?php endif; ?>
<?php
}

function admin_kaki(): void
{
    ?>
</main>
<script src="../assets/app.js?v=<?= APP_VERSI ?>" defer></script>
</body>
</html>
<?php
}

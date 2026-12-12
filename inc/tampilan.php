<?php
/** Kerangka tampilan halaman publik (gaya aplikasi HP, menu bawah melayang). */
declare(strict_types=1);

const CDN_CSS = [
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
    'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css',
];

function menu_publik(): array
{
    if (peran() === 'anggota') {
        return [
            'index.php' => ['house-door-fill', 'Beranda'],
            'rekam-jejak.php' => ['trophy-fill', 'Rekam jejak'],
            'kegiatan.php' => ['calendar2-week-fill', 'Kegiatan'],
            'aspirasi.php' => ['chat-heart-fill', 'Aspirasi'],
            'profil.php' => ['person-badge-fill', 'Profil'],
        ];
    }
    return [
        'index.php' => ['house-door-fill', 'Beranda'],
        'profil.php' => ['person-badge-fill', 'Profil'],
        'program.php' => ['lightbulb-fill', 'Program'],
        'kegiatan.php' => ['calendar2-week-fill', 'Kegiatan'],
        'aspirasi.php' => ['chat-heart-fill', 'Aspirasi'],
    ];
}

function foto_html(string $kelas = 'foto'): string
{
    $src = gambar_url(atur('foto'));
    if ($src !== '') {
        return '<img class="' . e($kelas) . '" src="' . e($src) . '" alt="Foto ' . e(atur('nama')) . '">';
    }
    // Tanpa foto: tampilkan inisial
    $kata = preg_split('/\s+/', trim(preg_replace('/\[.*?\]/', '', atur('nama')) ?? '')) ?: [];
    $ini = mb_strtoupper(mb_substr($kata[0] ?? '?', 0, 1) . mb_substr($kata[1] ?? '', 0, 1));
    return '<span class="' . e($kelas) . ' inisial" aria-hidden="true">' . e($ini) . '</span>';
}

function kepala(string $judul, string $aktif = ''): void
{
    $nama = atur('nama');
    $fase = fase();
    ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul === '' ? $nama : $judul . ' | ' . $nama) ?></title>
<meta name="description" content="<?= e(atur('slogan')) ?>">
<meta name="theme-color" content="<?= e(warna()) ?>">
<?php foreach (CDN_CSS as $c): ?><link rel="stylesheet" href="<?= e($c) ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="<?= e(url('assets/app.css')) ?>?v=<?= APP_VERSI ?>">
<link rel="stylesheet" href="<?= e(url('tema.php')) ?>?v=<?= e(substr(md5(warna()), 0, 6)) ?>">
<link rel="manifest" href="<?= e(url('manifest.php')) ?>">
</head>
<body>
<header class="atas">
  <div class="wrap atas-in">
    <a class="merek" href="index.php"><?= foto_html('foto-kecil') ?><span><?= e($nama) ?></span></a>
    <?php if ($fase === 'kampanye' && atur('nomor_urut') !== ''): ?>
      <span class="no-urut" title="Nomor urut">No. <?= e(atur('nomor_urut')) ?></span>
    <?php endif; ?>
  </div>
</header>
<?php if ($fase === 'tenang'): ?>
<div class="pita-tenang"><div class="wrap"><i class="bi bi-moon-stars"></i> Masa tenang pemilu. Materi kampanye disembunyikan sampai pemungutan suara selesai.</div></div>
<?php endif; ?>
<main class="wrap isi">
<?php
    $GLOBALS['__aktif'] = $aktif;
}

function kaki(): void
{
    $aktif = $GLOBALS['__aktif'] ?? '';
    ?>
</main>
<footer class="kaki wrap">
  <p><?= e(atur('nama')) ?> &middot; <?= e(atur('gelar_jabatan')) ?></p>
  <p><a href="privasi.php">Kebijakan privasi</a> &middot; <a href="admin/login.php">Masuk tim</a></p>
  <?php if (fase() === 'kampanye'): ?><p class="kecil">Materi kampanye. Disampaikan pada masa kampanye resmi sesuai jadwal KPU.</p><?php endif; ?>
</footer>
<nav class="menu-bawah" aria-label="Menu utama">
<?php foreach (menu_publik() as $href => [$ikon, $label]): ?>
  <a href="<?= e($href) ?>"<?= $href === $aktif ? ' class="aktif" aria-current="page"' : '' ?>><i class="bi bi-<?= e($ikon) ?>"></i><span><?= e($label) ?></span></a>
<?php endforeach; ?>
</nav>
<script src="<?= e(url('assets/app.js')) ?>?v=<?= APP_VERSI ?>" defer></script>
</body>
</html>
<?php
}

function kosong(string $pesan): string
{
    return '<div class="kosong"><i class="bi bi-inbox"></i><p>' . e($pesan) . '</p></div>';
}

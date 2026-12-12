<?php
declare(strict_types=1);
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/tampilan.php';

$anggota = peran() === 'anggota';
$misi = q('SELECT isi FROM misi ORDER BY urutan, id')->fetchAll(PDO::FETCH_COLUMN);
$akun = [];
foreach (preg_split('/\R/', atur('akun_resmi')) ?: [] as $baris) {
    [$label, $link] = array_map('trim', explode('|', $baris, 2) + ['', '']);
    if ($label !== '' && str_starts_with($link, 'https://')) {
        $akun[] = [$label, $link];
    }
}
kepala('Profil', 'profil.php');
?>
<section class="profil-atas">
  <?= foto_html('foto') ?>
  <div>
    <h1><?= e(atur('nama')) ?></h1>
    <p class="label-jabatan"><?= e(atur('gelar_jabatan')) ?></p>
    <p><i class="bi bi-geo-alt-fill"></i> <?= e(atur('dapil')) ?></p>
    <?php if ($anggota || boleh_kampanye()): ?><p><i class="bi bi-flag-fill"></i> <?= e(atur('partai')) ?></p><?php endif; ?>
  </div>
</section>

<section class="panel">
  <h2>Tentang saya</h2>
  <p><?= paragraf(atur('bio')) ?></p>
</section>

<section class="panel" id="visi">
  <h2><?= $anggota ? 'Visi untuk periode berikutnya' : 'Visi' ?></h2>
  <p class="visi"><?= paragraf(atur('visi')) ?></p>
  <?php if ($misi): ?>
  <h3>Misi</h3>
  <ol class="misi"><?php foreach ($misi as $m): ?><li><?= paragraf($m) ?></li><?php endforeach; ?></ol>
  <?php endif; ?>
</section>

<section class="panel">
  <h2>Kontak resmi</h2>
  <ul class="kontak">
    <?php if (atur('alamat_posko') !== ''): ?><li><i class="bi bi-building"></i> <?= e(atur('alamat_posko')) ?></li><?php endif; ?>
    <?php if (atur('email_publik') !== ''): ?><li><i class="bi bi-envelope"></i> <?= e(atur('email_publik')) ?></li><?php endif; ?>
    <?php foreach ($akun as [$label, $link]): ?>
      <li><i class="bi bi-link-45deg"></i> <a href="<?= e($link) ?>" rel="noopener nofollow" target="_blank"><?= e($label) ?></a></li>
    <?php endforeach; ?>
  </ul>
  <p class="kecil">Hanya akun di atas yang resmi. Waspadai akun palsu yang meminta uang atas nama kami.</p>
</section>
<?php kaki();

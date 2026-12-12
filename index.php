<?php
declare(strict_types=1);
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/tampilan.php';

$anggota = peran() === 'anggota';
$kampanye = boleh_kampanye();
$kegiatan = q('SELECT * FROM kegiatan WHERE tampil = 1 ORDER BY tanggal DESC, id DESC LIMIT 3')->fetchAll();
$agenda = q("SELECT * FROM agenda WHERE tampil = 1 AND mulai >= ? ORDER BY mulai LIMIT 3", [date('Y-m-d 00:00:00')])->fetchAll();
if (!$kampanye) {
    $agenda = array_values(array_filter($agenda, fn($a) => $a['jenis'] !== 'kampanye'));
}
$st = $anggota ? statistik() : null;

kepala('', 'index.php');
?>
<section class="hero">
  <div class="hero-foto"><?= foto_html('foto') ?></div>
  <div class="hero-teks">
    <p class="label-jabatan"><?= e(atur('gelar_jabatan')) ?></p>
    <h1><?= e(atur('nama')) ?></h1>
    <p class="dapil"><i class="bi bi-geo-alt-fill"></i> <?= e(atur('dapil')) ?></p>
    <?php if ($kampanye || $anggota): ?>
      <p class="partai">
        <?php if ($kampanye && gambar_url(atur('logo_partai')) !== ''): ?><img src="<?= e(gambar_url(atur('logo_partai'))) ?>" alt="" class="logo-partai"><?php endif; ?>
        <?= e(atur('partai')) ?>
      </p>
    <?php endif; ?>
    <p class="slogan"><?= e(atur('slogan')) ?></p>
  </div>
</section>

<?php if ($kampanye && atur('nomor_urut') !== ''): ?>
<section class="ajakan">
  <span class="no-besar"><?= e(atur('nomor_urut')) ?></span>
  <p><?= e(atur('ajakan') !== '' ? atur('ajakan') : 'Nomor urut ' . atur('nomor_urut') . ', ' . atur('partai') . ', ' . atur('dapil') . '.') ?></p>
</section>
<?php endif; ?>

<?php if ($st): ?>
<section class="angka" aria-label="Rekam jejak dalam angka">
  <a href="rekam-jejak.php"><b><?= $st['aspirasi'] ?></b><span>aspirasi diterima</span></a>
  <a href="rekam-jejak.php"><b><?= $st['selesai'] ?></b><span>aspirasi selesai</span></a>
  <a href="kegiatan.php?jenis=reses"><b><?= $st['reses'] ?></b><span>laporan reses</span></a>
  <a href="rekam-jejak.php"><b><?= $st['tercapai'] ?></b><span>capaian tercapai</span></a>
</section>
<?php endif; ?>

<section class="ikon-grid" aria-label="Menu">
  <a href="profil.php"><i class="bi bi-person-vcard"></i><span>Profil</span></a>
  <a href="profil.php#visi"><i class="bi bi-compass"></i><span><?= $anggota ? 'Visi ke depan' : 'Visi misi' ?></span></a>
  <a href="program.php"><i class="bi bi-lightbulb"></i><span>Program</span></a>
  <?php if ($anggota): ?><a href="rekam-jejak.php"><i class="bi bi-trophy"></i><span>Rekam jejak</span></a><?php endif; ?>
  <a href="kegiatan.php"><i class="bi bi-calendar2-week"></i><span>Agenda</span></a>
  <a href="kegiatan.php?jenis=reses"><i class="bi bi-camera-reels"></i><span><?= $anggota ? 'Laporan reses' : 'Dokumentasi' ?></span></a>
  <a href="aspirasi.php"><i class="bi bi-chat-heart"></i><span>Kirim aspirasi</span></a>
  <a href="aspirasi.php#cek"><i class="bi bi-search"></i><span>Cek aspirasi</span></a>
  <?php if (!$anggota): ?><a href="privasi.php"><i class="bi bi-shield-check"></i><span>Privasi</span></a><?php endif; ?>
</section>

<section>
  <div class="judul-bagian"><h2>Kegiatan terbaru</h2><a href="kegiatan.php">Semua</a></div>
  <?php if (!$kegiatan): echo kosong('Belum ada kegiatan yang dipublikasikan.'); endif; ?>
  <div class="kartu-list">
  <?php foreach ($kegiatan as $k): ?>
    <a class="kartu-keg" href="kegiatan.php?id=<?= (int)$k['id'] ?>">
      <?php if (gambar_url($k['gambar']) !== ''): ?><img src="<?= e(gambar_url($k['gambar'])) ?>" alt="" loading="lazy"><?php else: ?><span class="gambar-kosong"><i class="bi bi-<?= $k['jenis'] === 'reses' ? 'people-fill' : 'image' ?>"></i></span><?php endif; ?>
      <span class="kk-teks"><small><?= e(tgl($k['tanggal'])) ?> &middot; <?= e(ucfirst($k['jenis'])) ?></small><b><?= e($k['judul']) ?></b><small><?= e($k['lokasi']) ?></small></span>
    </a>
  <?php endforeach; ?>
  </div>
</section>

<?php if ($agenda): ?>
<section>
  <div class="judul-bagian"><h2>Agenda terdekat</h2><a href="kegiatan.php#agenda">Semua</a></div>
  <ul class="agenda">
  <?php foreach ($agenda as $a): ?>
    <li><span class="tgl-kotak"><b><?= e(date('j', strtotime($a['mulai']))) ?></b><?= e(explode(' ', tgl($a['mulai']))[1]) ?></span>
      <span><b><?= e($a['judul']) ?></b><small><?= e(tgl($a['mulai'], true)) ?> &middot; <?= e($a['tempat']) ?></small></span></li>
  <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section class="cta-aspirasi">
  <h2>Punya usulan atau keluhan?</h2>
  <p>Sampaikan aspirasi untuk <?= e(atur('dapil')) ?>. Anda mendapat kode untuk memantau tindak lanjutnya.</p>
  <a class="btn btn-utama" href="aspirasi.php"><i class="bi bi-send"></i> Kirim aspirasi</a>
</section>
<?php kaki();

<?php
declare(strict_types=1);
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/tampilan.php';

$st = statistik();
$capaian = q('SELECT * FROM capaian WHERE tampil = 1 ORDER BY jenis, tanggal DESC, id DESC')->fetchAll();
$perKategori = q("SELECT kategori, COUNT(*) n, SUM(CASE WHEN status='selesai' THEN 1 ELSE 0 END) s FROM aspirasi GROUP BY kategori ORDER BY n DESC")->fetchAll();
$grup = [];
foreach ($capaian as $c) {
    $grup[$c['jenis']][] = $c;
}
kepala('Rekam jejak', 'rekam-jejak.php');
?>
<h1 class="judul-hal">Rekam jejak</h1>
<p class="lead-kecil">Hasil kerja selama menjabat, dihitung dari data aspirasi dan laporan yang tercatat di aplikasi ini.</p>

<section class="angka">
  <div><b><?= $st['aspirasi'] ?></b><span>aspirasi diterima</span></div>
  <div><b><?= $st['selesai'] ?></b><span>selesai ditindaklanjuti</span></div>
  <div><b><?= $st['proses'] ?></b><span>sedang diproses</span></div>
  <div><b><?= $st['reses'] ?></b><span>laporan reses</span></div>
</section>

<?php if ($perKategori): ?>
<section class="panel">
  <h2>Aspirasi per bidang</h2>
  <?php foreach ($perKategori as $k): $n = (int)$k['n']; $s = (int)$k['s']; ?>
    <div class="baris-bar">
      <span><?= e(KATEGORI_ASPIRASI[$k['kategori']] ?? $k['kategori']) ?></span>
      <progress max="<?= $n ?>" value="<?= $s ?>"><?= $s ?> dari <?= $n ?></progress>
      <span class="kecil"><?= $s ?>/<?= $n ?> selesai</span>
    </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<?php foreach (JENIS_CAPAIAN as $jenis => [$label, $ikon]): if (empty($grup[$jenis])) continue; ?>
<section class="panel">
  <h2><i class="bi bi-<?= e($ikon) ?>"></i> <?= e($label) ?></h2>
  <ul class="capaian">
  <?php foreach ($grup[$jenis] as $c): ?>
    <li>
      <span class="badge status-<?= e($c['status']) ?>"><?= e(STATUS_CAPAIAN[$c['status']] ?? $c['status']) ?></span>
      <b><?= e($c['judul']) ?></b>
      <p><?= paragraf($c['keterangan']) ?></p>
      <small><?= e(tgl($c['tanggal'])) ?><?php if (str_starts_with($c['sumber'], 'https://')): ?> &middot; <a href="<?= e($c['sumber']) ?>" rel="noopener nofollow" target="_blank">Sumber</a><?php endif; ?></small>
    </li>
  <?php endforeach; ?>
  </ul>
</section>
<?php endforeach; ?>
<?php if (!$capaian): echo kosong('Capaian belum diisi.'); endif; ?>
<?php kaki();

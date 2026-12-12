<?php
declare(strict_types=1);
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/tampilan.php';

$JENIS = ['kegiatan' => 'Kegiatan', 'reses' => 'Reses', 'kunjungan' => 'Kunjungan kerja'];
$id = idGet();
if ($id) {
    $k = q('SELECT * FROM kegiatan WHERE id = ? AND tampil = 1', [$id])->fetch();
    if (!$k) {
        http_response_code(404);
    }
    kepala($k ? $k['judul'] : 'Tidak ditemukan', 'kegiatan.php');
    if (!$k) {
        echo kosong('Kegiatan tidak ditemukan.');
    } else { ?>
    <article class="detail">
      <p><a href="kegiatan.php"><i class="bi bi-arrow-left"></i> Semua kegiatan</a></p>
      <h1 class="judul-hal"><?= e($k['judul']) ?></h1>
      <p class="kecil"><?= e(tgl($k['tanggal'])) ?> &middot; <?= e($JENIS[$k['jenis']] ?? '') ?> &middot; <?= e($k['lokasi']) ?></p>
      <?php if (gambar_url($k['gambar']) !== ''): ?><img class="gambar-detail" src="<?= e(gambar_url($k['gambar'])) ?>" alt=""><?php endif; ?>
      <?php if ($k['video_id']): ?><div class="ratio ratio-16x9 my-3"><iframe src="https://www.youtube-nocookie.com/embed/<?= e($k['video_id']) ?>" title="Video kegiatan" allowfullscreen loading="lazy"></iframe></div><?php endif; ?>
      <div class="panel"><?= paragraf($k['isi']) ?></div>
    </article>
    <?php }
    kaki();
    exit;
}

$jenis = is_string($_GET['jenis'] ?? null) && isset($JENIS[$_GET['jenis']]) ? $_GET['jenis'] : '';
$hal = max(1, idGet('hal'));
$per = 12;
$where = 'tampil = 1' . ($jenis ? ' AND jenis = ?' : '');
$args = $jenis ? [$jenis] : [];
$list = q("SELECT * FROM kegiatan WHERE $where ORDER BY tanggal DESC, id DESC LIMIT " . ($per + 1) . ' OFFSET ' . (($hal - 1) * $per), $args)->fetchAll();
$adaLagi = count($list) > $per;
$list = array_slice($list, 0, $per);
$agenda = q('SELECT * FROM agenda WHERE tampil = 1 AND mulai >= ? ORDER BY mulai LIMIT 20', [date('Y-m-d 00:00:00')])->fetchAll();
if (!boleh_kampanye()) {
    $agenda = array_values(array_filter($agenda, fn($a) => $a['jenis'] !== 'kampanye'));
}
kepala('Kegiatan', 'kegiatan.php');
?>
<h1 class="judul-hal">Agenda &amp; kegiatan</h1>
<nav class="tab-pil" aria-label="Saring kegiatan">
  <a href="kegiatan.php"<?= $jenis === '' ? ' class="aktif"' : '' ?>>Semua</a>
  <?php foreach ($JENIS as $k => $v): ?><a href="kegiatan.php?jenis=<?= e($k) ?>"<?= $jenis === $k ? ' class="aktif"' : '' ?>><?= e($v) ?></a><?php endforeach; ?>
</nav>

<?php if ($agenda && $hal === 1): ?>
<section id="agenda">
  <h2>Agenda mendatang</h2>
  <ul class="agenda">
  <?php foreach ($agenda as $a): ?>
    <li><span class="tgl-kotak"><b><?= e(date('j', strtotime($a['mulai']))) ?></b><?= e(explode(' ', tgl($a['mulai']))[1]) ?></span>
      <span><b><?= e($a['judul']) ?></b><small><?= e(tgl($a['mulai'], true)) ?> &middot; <?= e($a['tempat']) ?></small><?php if ($a['keterangan'] !== ''): ?><small><?= e($a['keterangan']) ?></small><?php endif; ?></span></li>
  <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section>
  <h2><?= $jenis === 'reses' ? 'Laporan reses' : 'Dokumentasi kegiatan' ?></h2>
  <?php if (!$list): echo kosong('Belum ada kegiatan.'); endif; ?>
  <div class="kartu-list">
  <?php foreach ($list as $k): ?>
    <a class="kartu-keg" href="kegiatan.php?id=<?= (int)$k['id'] ?>">
      <?php if (gambar_url($k['gambar']) !== ''): ?><img src="<?= e(gambar_url($k['gambar'])) ?>" alt="" loading="lazy"><?php else: ?><span class="gambar-kosong"><i class="bi bi-<?= $k['video_id'] ? 'play-btn-fill' : ($k['jenis'] === 'reses' ? 'people-fill' : 'image') ?>"></i></span><?php endif; ?>
      <span class="kk-teks"><small><?= e(tgl($k['tanggal'])) ?> &middot; <?= e($JENIS[$k['jenis']] ?? '') ?></small><b><?= e($k['judul']) ?></b><small><?= e($k['lokasi']) ?></small></span>
    </a>
  <?php endforeach; ?>
  </div>
  <div class="halaman">
    <?php if ($hal > 1): ?><a class="btn btn-lembut" href="?<?= e(http_build_query(['jenis' => $jenis, 'hal' => $hal - 1])) ?>">Sebelumnya</a><?php endif; ?>
    <?php if ($adaLagi): ?><a class="btn btn-lembut" href="?<?= e(http_build_query(['jenis' => $jenis, 'hal' => $hal + 1])) ?>">Berikutnya</a><?php endif; ?>
  </div>
</section>
<?php kaki();

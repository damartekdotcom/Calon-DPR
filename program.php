<?php
declare(strict_types=1);
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/tampilan.php';

$program = q('SELECT * FROM program WHERE tampil = 1 ORDER BY urutan, id')->fetchAll();
kepala('Program', 'program.php');
?>
<h1 class="judul-hal">Program kerja</h1>
<p class="lead-kecil">Apa yang akan diperjuangkan untuk <?= e(atur('dapil')) ?>.</p>
<?php if (!$program): echo kosong('Program belum diisi.'); endif; ?>
<div class="program-list">
<?php foreach ($program as $p): ?>
  <details class="program">
    <summary><i class="bi bi-<?= e(preg_match('/^[a-z0-9-]{1,40}$/', $p['ikon']) ? $p['ikon'] : 'star') ?>"></i><span><b><?= e($p['judul']) ?></b><small><?= e($p['ringkasan']) ?></small></span></summary>
    <div class="program-isi"><?= paragraf($p['isi']) ?></div>
  </details>
<?php endforeach; ?>
</div>
<p class="kecil mt-3">Program adalah rencana kerja, bukan janji pemberian uang atau barang kepada pemilih.</p>
<?php kaki();

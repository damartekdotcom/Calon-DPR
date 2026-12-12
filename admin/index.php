<?php
declare(strict_types=1);
require __DIR__ . '/_inti.php';
$u = wajib_login();
$st = statistik();
$baru = (int)q("SELECT COUNT(*) FROM aspirasi WHERE status = 'baru'")->fetchColumn();
$fase = fase();
$faseTeks = [
    'kampanye' => ['Masa kampanye resmi', 'Nomor urut, logo partai dan ajakan memilih tampil di situs sampai ' . tgl(atur('kampanye_selesai')) . '.', 'success'],
    'tenang' => ['Masa tenang', 'Semua materi kampanye disembunyikan otomatis. Jangan unggah ajakan memilih sampai pemungutan suara selesai.', 'warning'],
    'biasa' => ['Di luar masa kampanye', 'Situs hanya menampilkan profil, kegiatan, rekam jejak dan layanan aspirasi. Nomor urut, logo partai dan ajakan memilih disembunyikan.', 'secondary'],
][$fase];
$log = q('SELECT l.aksi, l.detail, l.waktu, p.nama FROM log_admin l LEFT JOIN pengguna p ON p.id = l.pengguna_id ORDER BY l.id DESC LIMIT 8')->fetchAll();
admin_kepala('Ringkasan', 'index.php', $u);
?>
<h1 class="judul-hal">Ringkasan</h1>
<div class="alert alert-<?= e($faseTeks[2]) ?>"><b><?= e($faseTeks[0]) ?>.</b> <?= e($faseTeks[1]) ?>
  <br><span class="kecil">Mode situs: <b><?= peran() === 'anggota' ? 'Anggota DPR (petahana)' : 'Calon anggota DPR' ?></b>. Ubah di Pengaturan.</span></div>

<section class="angka">
  <a href="aspirasi.php?status=baru"><b><?= $baru ?></b><span>aspirasi baru</span></a>
  <a href="aspirasi.php"><b><?= $st['aspirasi'] ?></b><span>total aspirasi</span></a>
  <a href="aspirasi.php?status=selesai"><b><?= $st['selesai'] ?></b><span>selesai</span></a>
  <a href="konten.php?t=kegiatan"><b><?= $st['kegiatan'] ?></b><span>kegiatan tayang</span></a>
</section>

<section class="panel">
  <h2>Pengingat aturan</h2>
  <ul class="aturan">
    <li>Ajakan memilih, nomor urut dan logo partai hanya boleh selama masa kampanye resmi KPU. Isi tanggalnya di Pengaturan, situs mengatur sisanya.</li>
    <li>Jangan menjanjikan atau memberi uang, sembako atau barang kepada pemilih (UU 7/2017 Pasal 280 ayat 1 huruf j).</li>
    <li>Kegiatan reses adalah kerja dewan, bukan kampanye. Laporkan hasilnya, jangan sisipkan ajakan memilih.</li>
    <li>Jangan pakai anggaran reses atau fasilitas negara untuk membiayai situs dan konten kampanye.</li>
    <li>Akun media sosial kampanye resmi wajib didaftarkan ke KPU dan ditutup pada hari terakhir kampanye (PKPU 15/2023 Pasal 37 dan 38).</li>
    <li>Data warga hanya untuk menindaklanjuti aspirasi: jangan diekspor ke grup, dijual, atau dipakai untuk pesan kampanye.</li>
  </ul>
</section>

<?php if ($u['peran'] === 'admin' && $log): ?>
<section class="panel">
  <h2>Aktivitas tim terakhir</h2>
  <ul class="log"><?php foreach ($log as $l): ?><li><small><?= e(tgl($l['waktu'], true)) ?></small> <?= e($l['nama'] ?? '-') ?>: <?= e($l['aksi']) ?> <?= e($l['detail']) ?></li><?php endforeach; ?></ul>
</section>
<?php endif; ?>
<?php admin_kaki();

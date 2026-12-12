<?php
declare(strict_types=1);
require __DIR__ . '/_inti.php';
$u = wajib_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';
    $pid = (int)($_POST['id'] ?? 0);
    if ($aksi === 'ubah') {
        $status = teks('status', 20);
        if (isset(STATUS_ASPIRASI[$status])) {
            q('UPDATE aspirasi SET status = ?, tanggapan = ?, diubah = ? WHERE id = ?', [$status, teks('tanggapan', 3000), sekarang(), $pid]);
            catat('tindak lanjut aspirasi', '#' . $pid . ' ' . $status);
            flash('Tindak lanjut disimpan. Warga bisa melihatnya lewat kode aspirasi.');
        }
        redirect('aspirasi.php?id=' . $pid);
    }
    if ($u['peran'] === 'admin' && $aksi === 'hapus') {
        q('DELETE FROM aspirasi WHERE id = ?', [$pid]);
        catat('hapus aspirasi', '#' . $pid);
        flash('Aspirasi dan data pengirimnya sudah dihapus.');
        redirect('aspirasi.php');
    }
    if ($u['peran'] === 'admin' && $aksi === 'bersihkan') {
        $batas = date('Y-m-d H:i:s', strtotime('-' . max(1, (int)atur('simpan_aspirasi_bulan', '24')) . ' months'));
        $n = q('DELETE FROM aspirasi WHERE dibuat < ?', [$batas])->rowCount();
        catat('hapus aspirasi lama', $n . ' data');
        flash($n . ' aspirasi lama dihapus sesuai masa simpan.');
        redirect('aspirasi.php');
    }
}

$id = idGet();
if ($id) {
    $a = q('SELECT * FROM aspirasi WHERE id = ?', [$id])->fetch();
    admin_kepala('Aspirasi', 'aspirasi.php', $u);
    if (!$a) {
        echo '<p>Tidak ditemukan.</p>';
        admin_kaki();
        exit;
    }
    [$label, $w] = STATUS_ASPIRASI[$a['status']];
    ?>
    <p><a href="aspirasi.php"><i class="bi bi-arrow-left"></i> Semua aspirasi</a></p>
    <h1 class="judul-hal">Aspirasi <?= e($a['kode']) ?></h1>
    <div class="panel">
      <p><span class="badge text-bg-<?= e($w) ?>"><?= e($label) ?></span> <span class="kecil"><?= e(KATEGORI_ASPIRASI[$a['kategori']] ?? $a['kategori']) ?> &middot; <?= e($a['wilayah']) ?> &middot; <?= e(tgl($a['dibuat'], true)) ?></span></p>
      <p><?= paragraf($a['isi']) ?></p>
      <hr>
      <p class="kecil mb-0"><b>Pengirim:</b> <?= e($a['nama'] ?: 'Tanpa nama') ?> &middot; <b>Kontak:</b> <?= e($a['kontak'] ?: 'tidak diisi') ?><br>
      Data pengirim rahasia. Hanya untuk menghubungi warga soal aspirasi ini, jangan disalin ke grup atau dipakai untuk kampanye.</p>
    </div>
    <form method="post" class="panel">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
      <label class="form-label" for="status">Status</label>
      <select class="form-select" id="status" name="status"><?php foreach (STATUS_ASPIRASI as $k => [$l]): ?><option value="<?= e($k) ?>"<?= $a['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      <label class="form-label" for="tanggapan">Tanggapan untuk warga (terlihat saat mengecek kode)</label>
      <textarea class="form-control" id="tanggapan" name="tanggapan" rows="5"><?= e($a['tanggapan'] ?? '') ?></textarea>
      <p class="kecil">Tulis langkah nyata yang sudah dilakukan. Jangan menjanjikan uang atau barang.</p>
      <button class="btn btn-utama" type="submit">Simpan tindak lanjut</button>
    </form>
    <?php if ($u['peran'] === 'admin'): ?>
    <form method="post" data-yakin="Hapus aspirasi ini beserta data pengirimnya? Tidak bisa dibatalkan."><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
      <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bi bi-trash"></i> Hapus (misalnya atas permintaan warga)</button></form>
    <?php endif;
    admin_kaki();
    exit;
}

$status = is_string($_GET['status'] ?? null) && isset(STATUS_ASPIRASI[$_GET['status']]) ? $_GET['status'] : '';
$kat = is_string($_GET['kategori'] ?? null) && isset(KATEGORI_ASPIRASI[$_GET['kategori']]) ? $_GET['kategori'] : '';
$cari = is_string($_GET['cari'] ?? null) ? mb_substr(trim($_GET['cari']), 0, 60) : '';
$hal = max(1, idGet('hal'));
$w = [];
$p = [];
if ($status) { $w[] = 'status = ?'; $p[] = $status; }
if ($kat) { $w[] = 'kategori = ?'; $p[] = $kat; }
if ($cari !== '') { $w[] = '(wilayah LIKE ? OR isi LIKE ? OR kode = ?)'; $l = '%' . addcslashes($cari, '%_\\') . '%'; array_push($p, $l, $l, strtoupper($cari)); }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
$rows = q("SELECT id, kode, wilayah, kategori, status, dibuat, isi FROM aspirasi $where ORDER BY id DESC LIMIT 31 OFFSET " . (($hal - 1) * 30), $p)->fetchAll();
$lagi = count($rows) > 30;
$rows = array_slice($rows, 0, 30);

admin_kepala('Aspirasi', 'aspirasi.php', $u);
?>
<h1 class="judul-hal">Aspirasi warga</h1>
<form class="saring" method="get">
  <select class="form-select" name="status" aria-label="Status"><option value="">Semua status</option><?php foreach (STATUS_ASPIRASI as $k => [$l]): ?><option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <select class="form-select" name="kategori" aria-label="Bidang"><option value="">Semua bidang</option><?php foreach (KATEGORI_ASPIRASI as $k => $l): ?><option value="<?= e($k) ?>"<?= $kat === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <input class="form-control" name="cari" value="<?= e($cari) ?>" placeholder="Cari wilayah, isi, atau kode" aria-label="Cari">
  <button class="btn btn-utama" type="submit">Saring</button>
</form>
<?php if (!$rows): echo '<div class="kosong"><p>Tidak ada aspirasi.</p></div>'; endif; ?>
<ul class="daftar-aspirasi">
<?php foreach ($rows as $r): [$l, $wn] = STATUS_ASPIRASI[$r['status']]; ?>
  <li><a href="aspirasi.php?id=<?= (int)$r['id'] ?>">
    <span class="badge text-bg-<?= e($wn) ?>"><?= e($l) ?></span>
    <b><?= e(KATEGORI_ASPIRASI[$r['kategori']] ?? $r['kategori']) ?> &middot; <?= e($r['wilayah']) ?></b>
    <span><?= e(mb_strimwidth($r['isi'], 0, 140, '…')) ?></span>
    <small><?= e($r['kode']) ?> &middot; <?= e(tgl($r['dibuat'], true)) ?></small>
  </a></li>
<?php endforeach; ?>
</ul>
<div class="halaman">
  <?php if ($hal > 1): ?><a class="btn btn-lembut" href="?<?= e(http_build_query(['status' => $status, 'kategori' => $kat, 'cari' => $cari, 'hal' => $hal - 1])) ?>">Sebelumnya</a><?php endif; ?>
  <?php if ($lagi): ?><a class="btn btn-lembut" href="?<?= e(http_build_query(['status' => $status, 'kategori' => $kat, 'cari' => $cari, 'hal' => $hal + 1])) ?>">Berikutnya</a><?php endif; ?>
</div>
<?php if ($u['peran'] === 'admin'): ?>
<form method="post" class="mt-4" data-yakin="Hapus semua aspirasi yang lebih tua dari masa simpan?"><?= csrf_field() ?><input type="hidden" name="aksi" value="bersihkan">
  <button class="btn btn-outline-secondary btn-sm" type="submit"><i class="bi bi-trash"></i> Hapus aspirasi lebih dari <?= (int)atur('simpan_aspirasi_bulan', '24') ?> bulan</button></form>
<?php endif;
admin_kaki();

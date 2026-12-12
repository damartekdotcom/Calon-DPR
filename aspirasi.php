<?php
declare(strict_types=1);
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/tampilan.php';

$galat = [];
$kodeBaru = '';
$hasilCek = null;
$cekGalat = '';
$lama = ['nama' => '', 'kontak' => '', 'wilayah' => '', 'kategori' => '', 'isi' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'kirim') {
        foreach ($lama as $k => $_) {
            $lama[$k] = teks($k, $k === 'isi' ? 2000 : 120);
        }
        // Jebakan bot: kolom tersembunyi harus kosong; isian terlalu cepat (<3 detik) juga ditolak
        $terlaluCepat = (time() - (int)($_SESSION['form_mulai'] ?? 0)) < 3;
        if (teks('situs') !== '' || $terlaluCepat) {
            $galat[] = 'Pengiriman tidak dapat diproses. Coba lagi beberapa saat.';
        }
        if (mb_strlen($lama['wilayah']) < 3) {
            $galat[] = 'Isi kecamatan atau desa/kelurahan.';
        }
        if (!isset(KATEGORI_ASPIRASI[$lama['kategori']])) {
            $galat[] = 'Pilih bidang aspirasi.';
        }
        if (mb_strlen($lama['isi']) < 20) {
            $galat[] = 'Tulis aspirasi minimal 20 huruf supaya bisa kami pahami.';
        }
        if ($lama['kontak'] !== '' && !preg_match('/^(\+?62|0)8[0-9]{7,12}$/', preg_replace('/[\s-]/', '', $lama['kontak'])) && !filter_var($lama['kontak'], FILTER_VALIDATE_EMAIL)) {
            $galat[] = 'Kontak harus nomor HP (08xx) atau email yang benar, atau kosongkan saja.';
        }
        if (($_POST['setuju'] ?? '') !== '1') {
            $galat[] = 'Centang persetujuan pemrosesan data untuk mengirim.';
        }
        if (!$galat && !batas('aspirasi', 3, 3600)) {
            $galat[] = 'Terlalu banyak pengiriman dari perangkat ini. Coba lagi sejam lagi.';
        }
        if (!$galat) {
            $abjad = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            do {
                $kode = 'A';
                for ($i = 0; $i < 9; $i++) {
                    $kode .= $abjad[random_int(0, strlen($abjad) - 1)];
                }
            } while (q('SELECT 1 FROM aspirasi WHERE kode = ?', [$kode])->fetchColumn());
            $now = sekarang();
            q('INSERT INTO aspirasi (kode, nama, kontak, wilayah, kategori, isi, status, ip_hash, setuju_pada, dibuat) VALUES (?,?,?,?,?,?,?,?,?,?)',
                [$kode, $lama['nama'], $lama['kontak'], $lama['wilayah'], $lama['kategori'], $lama['isi'], 'baru', ip_hash(), $now, $now]);
            $kodeBaru = $kode;
            $lama = array_map(fn() => '', $lama);
        }
    } elseif ($aksi === 'cek') {
        $kode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', teks('kode', 20)) ?? '');
        if (!batas('cek', 20, 600)) {
            $cekGalat = 'Terlalu sering mengecek. Coba lagi 10 menit lagi.';
        } else {
            $hasilCek = q('SELECT kode, wilayah, kategori, status, tanggapan, dibuat, diubah FROM aspirasi WHERE kode = ?', [$kode])->fetch() ?: false;
            if ($hasilCek === false) {
                $cekGalat = 'Kode tidak ditemukan. Periksa lagi penulisannya.';
            }
        }
    }
}
$_SESSION['form_mulai'] = time();

kepala('Aspirasi', 'aspirasi.php');
?>
<h1 class="judul-hal">Sampaikan aspirasi</h1>
<p class="lead-kecil">Usulan, keluhan, atau masalah di <?= e(atur('dapil')) ?>. Setiap aspirasi dicatat dan bisa Anda pantau dengan kode.</p>

<?php if ($kodeBaru): ?>
<div class="alert alert-success kode-box" role="status">
  <p class="mb-1"><b>Terima kasih, aspirasi Anda sudah kami terima.</b></p>
  <p class="mb-1">Simpan kode ini untuk memantau tindak lanjutnya:</p>
  <p class="kode"><?= e($kodeBaru) ?></p>
  <button type="button" class="btn btn-lembut btn-sm" data-salin="<?= e($kodeBaru) ?>"><i class="bi bi-copy"></i> Salin kode</button>
</div>
<?php endif; ?>

<?php if ($galat): ?>
<div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" class="panel" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="kirim">
  <div class="jebakan" aria-hidden="true"><label>Situs <input type="text" name="situs" tabindex="-1" autocomplete="off"></label></div>

  <label class="form-label" for="wilayah">Kecamatan, desa/kelurahan <span class="wajib">*</span></label>
  <input class="form-control" id="wilayah" name="wilayah" maxlength="120" required value="<?= e($lama['wilayah']) ?>" placeholder="Contoh: Kec. Sukamaju, Desa Sukarame">

  <label class="form-label" for="kategori">Bidang <span class="wajib">*</span></label>
  <select class="form-select" id="kategori" name="kategori" required>
    <option value="">Pilih bidang</option>
    <?php foreach (KATEGORI_ASPIRASI as $k => $v): ?><option value="<?= e($k) ?>"<?= $lama['kategori'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
  </select>

  <label class="form-label" for="isi">Aspirasi Anda <span class="wajib">*</span></label>
  <textarea class="form-control" id="isi" name="isi" rows="5" maxlength="2000" required placeholder="Ceritakan masalahnya, lokasinya, dan sejak kapan."><?= e($lama['isi']) ?></textarea>
  <p class="kecil">Jangan tulis NIK, nomor KK, rekening, atau data kesehatan di sini.</p>

  <label class="form-label" for="nama">Nama <span class="kecil">(boleh dikosongkan)</span></label>
  <input class="form-control" id="nama" name="nama" maxlength="100" value="<?= e($lama['nama']) ?>" autocomplete="name">

  <label class="form-label" for="kontak">No. HP atau email <span class="kecil">(boleh dikosongkan, hanya agar tim bisa menghubungi Anda)</span></label>
  <input class="form-control" id="kontak" name="kontak" maxlength="100" value="<?= e($lama['kontak']) ?>" inputmode="email">

  <div class="form-check setuju">
    <input class="form-check-input" type="checkbox" value="1" id="setuju" name="setuju" required>
    <label class="form-check-label" for="setuju">
      Saya setuju data di atas diproses oleh <?= e(atur('pengelola_data')) ?> hanya untuk menindaklanjuti aspirasi ini, disimpan paling lama <?= (int)atur('simpan_aspirasi_bulan', '24') ?> bulan, dan tidak dijual atau dipakai untuk kampanye. Saya bisa meminta data dihapus kapan saja. <a href="privasi.php" target="_blank">Baca kebijakan privasi</a>.
    </label>
  </div>
  <button class="btn btn-utama w-100" type="submit"><i class="bi bi-send"></i> Kirim aspirasi</button>
</form>

<section class="panel" id="cek">
  <h2>Cek tindak lanjut</h2>
  <form method="post" class="cek-form">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="cek">
    <label class="visually-hidden" for="kode">Kode aspirasi</label>
    <input class="form-control" id="kode" name="kode" maxlength="20" placeholder="Kode, contoh: A7KQ2M9XRT" autocapitalize="characters" required>
    <button class="btn btn-utama" type="submit">Cek</button>
  </form>
  <?php if ($cekGalat): ?><p class="text-danger mt-2"><?= e($cekGalat) ?></p><?php endif; ?>
  <?php if ($hasilCek): [$label, $warnaS] = STATUS_ASPIRASI[$hasilCek['status']] ?? ['?', 'secondary']; ?>
    <div class="hasil-cek">
      <p><span class="badge text-bg-<?= e($warnaS) ?>"><?= e($label) ?></span></p>
      <p class="kecil">Kode <?= e($hasilCek['kode']) ?> &middot; <?= e(KATEGORI_ASPIRASI[$hasilCek['kategori']] ?? '') ?> &middot; <?= e($hasilCek['wilayah']) ?><br>Dikirim <?= e(tgl($hasilCek['dibuat'], true)) ?><?php if ($hasilCek['diubah']): ?>, diperbarui <?= e(tgl($hasilCek['diubah'], true)) ?><?php endif; ?></p>
      <?php if ($hasilCek['tanggapan']): ?><div class="tanggapan"><b>Tanggapan tim:</b><br><?= paragraf($hasilCek['tanggapan']) ?></div><?php endif; ?>
    </div>
  <?php endif; ?>
</section>
<?php kaki();

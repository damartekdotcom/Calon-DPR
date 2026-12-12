<?php
declare(strict_types=1);
require __DIR__ . '/_inti.php';
$u = wajib_login('admin');

$F = [
    'Identitas' => [
        'peran' => ['Mode situs', ['calon' => 'Calon anggota DPR', 'anggota' => 'Anggota DPR yang sedang menjabat (petahana)']],
        'nama' => ['Nama lengkap (dengan gelar)', 'text'],
        'gelar_jabatan' => ['Keterangan di bawah nama, mis. "Calon Anggota DPR RI" atau "Anggota DPR RI Komisi X"', 'text'],
        'partai' => ['Nama partai', 'text'],
        'dapil' => ['Daerah pemilihan', 'text'],
        'slogan' => ['Kalimat singkat', 'text'],
        'bio' => ['Riwayat singkat', 'textarea'],
        'visi' => ['Visi (untuk petahana: visi periode berikutnya)', 'textarea'],
        'foto' => ['Foto resmi', 'image'],
        'warna_utama' => ['Warna utama situs', 'color'],
    ],
    'Masa kampanye (jadwal resmi KPU)' => [
        'kampanye_mulai' => ['Hari pertama kampanye', 'date'],
        'kampanye_selesai' => ['Hari terakhir kampanye (besoknya masa tenang)', 'date'],
        'hari_pemungutan' => ['Hari pemungutan suara', 'date'],
        'nomor_urut' => ['Nomor urut (tampil hanya selama masa kampanye)', 'text'],
        'logo_partai' => ['Logo partai (tampil hanya selama masa kampanye)', 'image'],
        'ajakan' => ['Kalimat ajakan (tampil hanya selama masa kampanye)', 'text'],
    ],
    'Kontak & data pribadi' => [
        'alamat_posko' => ['Alamat posko / rumah aspirasi', 'text'],
        'email_publik' => ['Email publik', 'text'],
        'akun_resmi' => ['Akun resmi, satu per baris: Label|https://tautan', 'textarea'],
        'pengelola_data' => ['Pengelola data pribadi (nama tim, alamat, email) untuk kebijakan privasi', 'textarea'],
        'simpan_aspirasi_bulan' => ['Lama simpan data aspirasi (bulan)', 'number'],
    ],
];

$galat = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $simpan = [];
    foreach ($F as $grup) {
        foreach ($grup as $k => [$label, $tipe]) {
            if ($tipe === 'image') {
                $g = null;
                $baru = unggah_gambar($k, $g);
                if ($g) { $galat[] = $label . ': ' . $g; }
                if ($baru !== '') { hapus_gambar(atur($k)); $simpan[$k] = $baru; }
                elseif (($_POST['hapus_' . $k] ?? '') === '1') { hapus_gambar(atur($k)); $simpan[$k] = ''; }
                continue;
            }
            $v = teks($k, $tipe === 'textarea' ? 5000 : 200);
            if (is_array($tipe) && !isset($tipe[$v])) { $v = array_key_first($tipe); }
            if ($tipe === 'date' && $v !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) { $galat[] = $label . ' tidak valid.'; }
            if ($tipe === 'color' && !preg_match('/^#[0-9a-fA-F]{6}$/', $v)) { $v = '#14406e'; }
            if ($tipe === 'number') { $v = (string)max(1, min(120, (int)$v)); }
            if ($k === 'nomor_urut' && $v !== '' && !preg_match('/^[0-9]{1,3}$/', $v)) { $galat[] = 'Nomor urut hanya angka.'; }
            $simpan[$k] = $v;
        }
    }
    $m = $simpan['kampanye_mulai']; $s = $simpan['kampanye_selesai']; $c = $simpan['hari_pemungutan'];
    if (($m === '') !== ($s === '')) { $galat[] = 'Isi tanggal mulai dan selesai kampanye bersama-sama, atau kosongkan keduanya.'; }
    if ($m !== '' && $s !== '' && $s < $m) { $galat[] = 'Hari terakhir kampanye tidak boleh sebelum hari pertama.'; }
    if ($c !== '' && $s !== '' && $c <= $s) { $galat[] = 'Hari pemungutan harus setelah hari terakhir kampanye.'; }
    if (!$galat) {
        foreach ($simpan as $k => $v) { atur_simpan($k, $v); }
        catat('ubah pengaturan');
        flash('Pengaturan disimpan.');
        redirect('pengaturan.php');
    }
}

admin_kepala('Pengaturan', 'pengaturan.php', $u);
?>
<h1 class="judul-hal">Pengaturan</h1>
<?php if ($galat): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <?php foreach ($F as $judulGrup => $grup): ?>
  <fieldset class="panel">
    <legend class="h5"><?= e($judulGrup) ?></legend>
    <?php if (str_starts_with($judulGrup, 'Masa')): ?><p class="kecil">Ambil tanggal dari keputusan KPU. Di luar rentang ini, nomor urut, logo partai, ajakan dan agenda kampanye otomatis disembunyikan, termasuk selama masa tenang.</p><?php endif; ?>
    <?php foreach ($grup as $k => [$label, $tipe]): $v = $_SERVER['REQUEST_METHOD'] === 'POST' && $tipe !== 'image' ? teks($k, 5000) : atur($k); $fid = 'p_' . $k; ?>
      <label class="form-label" for="<?= e($fid) ?>"><?= e($label) ?></label>
      <?php if (is_array($tipe)): ?>
        <select class="form-select" id="<?= e($fid) ?>" name="<?= e($k) ?>"><?php foreach ($tipe as $ov => $ol): ?><option value="<?= e($ov) ?>"<?= $v === $ov ? ' selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?></select>
      <?php elseif ($tipe === 'textarea'): ?>
        <textarea class="form-control" id="<?= e($fid) ?>" name="<?= e($k) ?>" rows="4"><?= e($v) ?></textarea>
      <?php elseif ($tipe === 'image'): ?>
        <?php if (gambar_url($v) !== ''): ?><p><img src="<?= e(gambar_url($v)) ?>" alt="" class="pratinjau-kecil"> <label class="kecil"><input type="checkbox" name="hapus_<?= e($k) ?>" value="1"> hapus</label></p><?php endif; ?>
        <input class="form-control" type="file" id="<?= e($fid) ?>" name="<?= e($k) ?>" accept="image/jpeg,image/png,image/webp">
      <?php else: ?>
        <input class="form-control<?= $tipe === 'color' ? ' form-control-color' : '' ?>" type="<?= e($tipe) ?>" id="<?= e($fid) ?>" name="<?= e($k) ?>" value="<?= e($v) ?>">
      <?php endif; ?>
    <?php endforeach; ?>
  </fieldset>
  <?php endforeach; ?>
  <button class="btn btn-utama" type="submit"><i class="bi bi-check-lg"></i> Simpan pengaturan</button>
</form>
<?php admin_kaki();

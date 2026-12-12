<?php
/** Kelola isi situs: misi, program, agenda, kegiatan/reses, capaian. Satu mesin untuk semua tabel. */
declare(strict_types=1);
require __DIR__ . '/_inti.php';
$u = wajib_login();

$T = [
    'misi' => ['Misi', 'urutan, id', [
        'isi' => ['Misi', 'textarea', true],
        'urutan' => ['Urutan', 'number', false],
    ]],
    'program' => ['Program', 'urutan, id', [
        'judul' => ['Judul program', 'text', true],
        'ringkasan' => ['Ringkasan satu baris', 'text', false],
        'isi' => ['Penjelasan', 'textarea', true],
        'ikon' => ['Ikon (nama Bootstrap Icons, mis. mortarboard, hospital, tree)', 'ikon', false],
        'urutan' => ['Urutan', 'number', false],
        'tampil' => ['Tampilkan di situs', 'check', false],
    ]],
    'agenda' => ['Agenda', 'mulai DESC', [
        'judul' => ['Nama acara', 'text', true],
        'jenis' => ['Jenis', ['kegiatan' => 'Kegiatan umum', 'reses' => 'Reses / serap aspirasi', 'kampanye' => 'Kampanye (hanya tampil saat masa kampanye)'], true],
        'tempat' => ['Tempat', 'text', false],
        'mulai' => ['Waktu mulai', 'datetime', true],
        'keterangan' => ['Keterangan', 'textarea', false],
        'tampil' => ['Tampilkan di situs', 'check', false],
    ]],
    'kegiatan' => ['Kegiatan & reses', 'tanggal DESC, id DESC', [
        'judul' => ['Judul', 'text', true],
        'jenis' => ['Jenis', ['kegiatan' => 'Kegiatan', 'reses' => 'Laporan reses', 'kunjungan' => 'Kunjungan kerja'], true],
        'tanggal' => ['Tanggal', 'date', true],
        'lokasi' => ['Lokasi', 'text', false],
        'isi' => ['Laporan / cerita kegiatan', 'textarea', true],
        'gambar' => ['Foto (JPG/PNG/WEBP, maks 3 MB)', 'image', false],
        'video_id' => ['Tautan video YouTube (opsional)', 'youtube', false],
        'tampil' => ['Tampilkan di situs', 'check', false],
    ]],
    'capaian' => ['Capaian', 'jenis, tanggal DESC', [
        'jenis' => ['Jenis', array_map(fn($x) => $x[0], JENIS_CAPAIAN), true],
        'judul' => ['Judul capaian', 'text', true],
        'keterangan' => ['Keterangan (sebutkan fakta yang bisa dicek)', 'textarea', true],
        'status' => ['Status', STATUS_CAPAIAN, true],
        'tanggal' => ['Tanggal', 'date', false],
        'sumber' => ['Tautan sumber (https, mis. berita atau dokumen resmi)', 'url', false],
        'tampil' => ['Tampilkan di situs', 'check', false],
    ]],
];

$t = is_string($_GET['t'] ?? null) && isset($T[$_GET['t']]) ? $_GET['t'] : 'kegiatan';
[$judulT, $urut, $F] = $T[$t];
$id = idGet();
$galat = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    if (($_POST['aksi'] ?? '') === 'hapus') {
        if ($u['peran'] !== 'admin') {
            http_response_code(403);
            exit('Hanya admin yang bisa menghapus.');
        }
        $hid = (int)($_POST['id'] ?? 0);
        if ($t === 'kegiatan') {
            hapus_gambar(q('SELECT gambar FROM kegiatan WHERE id = ?', [$hid])->fetchColumn() ?: null);
        }
        q("DELETE FROM $t WHERE id = ?", [$hid]);
        catat('hapus ' . $t, '#' . $hid);
        flash('Data dihapus.');
        redirect('konten.php?t=' . $t);
    }

    $nilai = [];
    $lamaRow = $id ? q("SELECT * FROM $t WHERE id = ?", [$id])->fetch() : null;
    foreach ($F as $kol => [$label, $tipe, $wajib]) {
        $v = match (true) {
            is_array($tipe) => (isset($tipe[teks($kol, 40)]) ? teks($kol, 40) : ''),
            $tipe === 'textarea' => teks($kol, 5000),
            $tipe === 'number' => (string)(int)teks($kol, 9),
            $tipe === 'check' => (($_POST[$kol] ?? '') === '1' ? '1' : '0'),
            $tipe === 'date' => (preg_match('/^\d{4}-\d{2}-\d{2}$/', teks($kol, 10)) ? teks($kol, 10) : ''),
            $tipe === 'datetime' => (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', teks($kol, 16)) ? str_replace('T', ' ', teks($kol, 16)) . ':00' : ''),
            $tipe === 'ikon' => (preg_match('/^[a-z0-9-]{1,40}$/', teks($kol, 40)) ? teks($kol, 40) : 'star'),
            $tipe === 'url' => (str_starts_with(teks($kol, 255), 'https://') && filter_var(teks($kol, 255), FILTER_VALIDATE_URL) ? teks($kol, 255) : ''),
            $tipe === 'youtube' => youtube_id(teks($kol, 255)),
            $tipe === 'image' => null,
            default => teks($kol, $kol === 'judul' ? 150 : 255),
        };
        if ($tipe === 'image') {
            $g = null;
            $baru = unggah_gambar($kol, $g);
            if ($g) {
                $galat[] = $label . ': ' . $g;
            }
            if ($baru !== '') {
                hapus_gambar($lamaRow[$kol] ?? null);
                $nilai[$kol] = $baru;
            } elseif (($_POST['hapus_' . $kol] ?? '') === '1') {
                hapus_gambar($lamaRow[$kol] ?? null);
                $nilai[$kol] = null;
            }
            continue;
        }
        if ($tipe === 'youtube' && teks($kol, 255) !== '' && $v === '') {
            $galat[] = 'Tautan video harus dari YouTube (https://youtube.com/... atau https://youtu.be/...).';
        }
        if ($tipe === 'url' && teks($kol, 255) !== '' && $v === '') {
            $galat[] = $label . ': harus tautan https yang benar.';
        }
        if ($wajib && $v === '') {
            $galat[] = $label . ' wajib diisi.';
        }
        $nilai[$kol] = ($tipe === 'youtube' && $v === '') ? null : $v;
    }
    if (!$galat) {
        $kol = array_keys($nilai);
        if ($id) {
            q("UPDATE $t SET " . implode(', ', array_map(fn($k) => "$k = ?", $kol)) . ' WHERE id = ?', [...array_values($nilai), $id]);
            catat('ubah ' . $t, '#' . $id);
        } else {
            q("INSERT INTO $t (" . implode(', ', $kol) . ') VALUES (' . implode(', ', array_fill(0, count($kol), '?')) . ')', array_values($nilai));
            catat('tambah ' . $t, (string)($nilai['judul'] ?? ''));
        }
        flash('Tersimpan.');
        redirect('konten.php?t=' . $t);
    }
}

admin_kepala($judulT, 'konten.php?t=' . $t, $u);
$form = isset($_GET['baru']) || $id || $galat;

if (!$form):
    $rows = q("SELECT * FROM $t ORDER BY $urut")->fetchAll();
    $kolom = array_slice(array_filter(array_keys($F), fn($k) => !in_array($F[$k][1], ['textarea', 'image', 'youtube', 'check'], true)), 0, 3);
?>
<div class="judul-bagian"><h1 class="judul-hal"><?= e($judulT) ?></h1><a class="btn btn-utama" href="konten.php?t=<?= e($t) ?>&amp;baru=1"><i class="bi bi-plus-lg"></i> Tambah</a></div>
<?php if ($t === 'kegiatan'): ?><p class="kecil">Laporan reses dan kunjungan kerja ditampilkan sebagai rekam jejak. Tulis apa yang didengar dan ditindaklanjuti, tanpa ajakan memilih.</p><?php endif; ?>
<?php if ($t === 'capaian'): ?><p class="kecil">Tulis hanya capaian yang benar-benar terjadi dan bisa dibuktikan. Sertakan tautan sumber bila ada.</p><?php endif; ?>
<?php if (!$rows): echo '<div class="kosong"><p>Belum ada data.</p></div>'; else: ?>
<div class="table-responsive"><table class="table align-middle">
  <thead><tr><?php foreach ($kolom as $k): ?><th><?= e($F[$k][0]) ?></th><?php endforeach; ?><?php if (isset($F['tampil'])): ?><th>Tayang</th><?php endif; ?><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <?php foreach ($kolom as $k): $tp = $F[$k][1]; ?><td><?= e(is_array($tp) ? ($tp[$r[$k]] ?? $r[$k]) : ($tp === 'date' || $tp === 'datetime' ? tgl($r[$k], $tp === 'datetime') : mb_strimwidth((string)$r[$k], 0, 80, '…'))) ?></td><?php endforeach; ?>
      <?php if (isset($F['tampil'])): ?><td><?= $r['tampil'] ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash text-muted"></i>' ?></td><?php endif; ?>
      <td class="text-end text-nowrap">
        <a class="btn btn-sm btn-lembut" href="konten.php?t=<?= e($t) ?>&amp;id=<?= (int)$r['id'] ?>">Ubah</a>
        <?php if ($u['peran'] === 'admin'): ?>
        <form method="post" class="d-inline" data-yakin="Hapus data ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger">Hapus</button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif;
else:
    $r = $id ? (q("SELECT * FROM $t WHERE id = ?", [$id])->fetch() ?: []) : [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach ($F as $k => $_) {
            $r[$k] = $_POST[$k] ?? ($r[$k] ?? '');
        }
    }
    if (!$id && !$galat) {
        $r['tampil'] = '1';
    }
?>
<p><a href="konten.php?t=<?= e($t) ?>"><i class="bi bi-arrow-left"></i> <?= e($judulT) ?></a></p>
<h1 class="judul-hal"><?= $id ? 'Ubah' : 'Tambah' ?> <?= e(mb_strtolower($judulT)) ?></h1>
<?php if ($galat): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="panel">
  <?= csrf_field() ?>
  <?php foreach ($F as $k => [$label, $tipe, $wajib]): $v = (string)($r[$k] ?? ''); $fid = 'f_' . $k; ?>
    <?php if ($tipe === 'check'): ?>
      <div class="form-check my-3"><input class="form-check-input" type="checkbox" name="<?= e($k) ?>" id="<?= e($fid) ?>" value="1"<?= $v === '1' ? ' checked' : '' ?>><label class="form-check-label" for="<?= e($fid) ?>"><?= e($label) ?></label></div>
    <?php continue; endif; ?>
    <label class="form-label" for="<?= e($fid) ?>"><?= e($label) ?><?= $wajib ? ' <span class="wajib">*</span>' : '' ?></label>
    <?php if (is_array($tipe)): ?>
      <select class="form-select" name="<?= e($k) ?>" id="<?= e($fid) ?>"><?php foreach ($tipe as $ov => $ol): ?><option value="<?= e((string)$ov) ?>"<?= $v === (string)$ov ? ' selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?></select>
    <?php elseif ($tipe === 'textarea'): ?>
      <textarea class="form-control" name="<?= e($k) ?>" id="<?= e($fid) ?>" rows="6"><?= e($v) ?></textarea>
    <?php elseif ($tipe === 'image'): ?>
      <?php if (gambar_url($v) !== ''): ?><p><img src="<?= e(gambar_url($v)) ?>" alt="" class="pratinjau-kecil"> <label class="kecil"><input type="checkbox" name="hapus_<?= e($k) ?>" value="1"> hapus foto</label></p><?php endif; ?>
      <input class="form-control" type="file" name="<?= e($k) ?>" id="<?= e($fid) ?>" accept="image/jpeg,image/png,image/webp">
    <?php elseif ($tipe === 'youtube'): ?>
      <input class="form-control" type="url" name="<?= e($k) ?>" id="<?= e($fid) ?>" value="<?= $v !== '' && preg_match('/^[A-Za-z0-9_-]{11}$/', $v) ? e('https://youtu.be/' . $v) : e($v) ?>" placeholder="https://youtu.be/...">
    <?php else:
        $html = ['number' => 'number', 'date' => 'date', 'datetime' => 'datetime-local', 'url' => 'url'][$tipe] ?? 'text';
        if ($tipe === 'datetime' && $v !== '') { $v = substr(str_replace(' ', 'T', $v), 0, 16); } ?>
      <input class="form-control" type="<?= e($html) ?>" name="<?= e($k) ?>" id="<?= e($fid) ?>" value="<?= e($v) ?>"<?= $wajib ? ' required' : '' ?>>
    <?php endif; ?>
  <?php endforeach; ?>
  <button class="btn btn-utama mt-3" type="submit"><i class="bi bi-check-lg"></i> Simpan</button>
</form>
<?php endif;
admin_kaki();

<?php
declare(strict_types=1);
require __DIR__ . '/_inti.php';
$u = wajib_login('admin');
$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'tambah') {
        $nama = teks('nama', 100);
        $email = mb_strtolower(teks('email', 190));
        $peranB = teks('peran', 10) === 'admin' ? 'admin' : 'staf';
        $sandi = is_string($_POST['sandi'] ?? null) ? $_POST['sandi'] : '';
        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $galat = 'Isi nama dan email yang benar.';
        } elseif (mb_strlen($sandi) < 12) {
            $galat = 'Sandi minimal 12 karakter.';
        } elseif (q('SELECT 1 FROM pengguna WHERE email = ?', [$email])->fetchColumn()) {
            $galat = 'Email sudah terdaftar.';
        } else {
            q('INSERT INTO pengguna (nama, email, sandi_hash, peran, aktif, dibuat) VALUES (?,?,?,?,1,?)', [$nama, $email, password_hash($sandi, PASSWORD_DEFAULT), $peranB, sekarang()]);
            catat('tambah pengguna', $email);
            flash('Anggota tim ditambahkan. Berikan sandinya secara langsung, bukan lewat grup.');
            redirect('pengguna.php');
        }
    } elseif ($aksi === 'aktif') {
        $pid = (int)($_POST['id'] ?? 0);
        if ($pid !== (int)$u['id']) {
            q('UPDATE pengguna SET aktif = 1 - aktif WHERE id = ?', [$pid]);
            catat('ubah status pengguna', '#' . $pid);
        }
        redirect('pengguna.php');
    }
}
$rows = q('SELECT id, nama, email, peran, aktif, login_terakhir FROM pengguna ORDER BY id')->fetchAll();
admin_kepala('Tim', 'pengguna.php', $u);
?>
<h1 class="judul-hal">Tim pengelola</h1>
<p class="kecil">Admin: semua menu. Staf: aspirasi dan konten, tanpa hapus dan tanpa pengaturan.</p>
<ul class="daftar-aspirasi">
<?php foreach ($rows as $r): ?>
  <li><div class="d-flex justify-content-between align-items-center gap-2 p-2">
    <span><b><?= e($r['nama']) ?></b> <span class="badge text-bg-light"><?= e($r['peran']) ?></span><br><small><?= e($r['email']) ?> &middot; masuk terakhir <?= e(tgl($r['login_terakhir'], true) ?: 'belum pernah') ?></small></span>
    <?php if ((int)$r['id'] !== (int)$u['id']): ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="aktif"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm <?= $r['aktif'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"><?= $r['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
    <?php endif; ?>
  </div></li>
<?php endforeach; ?>
</ul>
<form method="post" class="panel">
  <h2 class="h5">Tambah anggota tim</h2>
  <?php if ($galat): ?><div class="alert alert-danger"><?= e($galat) ?></div><?php endif; ?>
  <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
  <label class="form-label" for="nama">Nama</label><input class="form-control" id="nama" name="nama" required>
  <label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" required>
  <label class="form-label" for="peran">Peran</label><select class="form-select" id="peran" name="peran"><option value="staf">Staf</option><option value="admin">Admin</option></select>
  <label class="form-label" for="sandi">Sandi awal (minimal 12 karakter)</label><input class="form-control" type="password" id="sandi" name="sandi" required minlength="12" autocomplete="new-password">
  <button class="btn btn-utama mt-3" type="submit">Tambah</button>
</form>
<?php admin_kaki();

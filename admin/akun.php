<?php
declare(strict_types=1);
require __DIR__ . '/_inti.php';
$u = wajib_login();
$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $lama = is_string($_POST['lama'] ?? null) ? $_POST['lama'] : '';
    $baru = is_string($_POST['baru'] ?? null) ? $_POST['baru'] : '';
    $hash = (string)q('SELECT sandi_hash FROM pengguna WHERE id = ?', [$u['id']])->fetchColumn();
    if (!batas('ganti_sandi', 5, 900)) {
        $galat = 'Terlalu banyak percobaan. Tunggu 15 menit.';
    } elseif (!password_verify($lama, $hash)) {
        $galat = 'Sandi lama salah.';
    } elseif (mb_strlen($baru) < 12) {
        $galat = 'Sandi baru minimal 12 karakter.';
    } elseif (($_POST['ulang'] ?? '') !== $baru) {
        $galat = 'Ulangi sandi baru dengan sama persis.';
    } else {
        q('UPDATE pengguna SET sandi_hash = ? WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true);
        catat('ganti sandi');
        flash('Sandi diganti.');
        redirect('index.php');
    }
}
admin_kepala('Sandi saya', 'akun.php', $u);
?>
<form method="post" class="panel login-box">
  <h1 class="h4">Ganti sandi</h1>
  <?php if ($galat): ?><div class="alert alert-danger"><?= e($galat) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label class="form-label" for="lama">Sandi lama</label><input class="form-control" type="password" id="lama" name="lama" required autocomplete="current-password">
  <label class="form-label" for="baru">Sandi baru (minimal 12 karakter)</label><input class="form-control" type="password" id="baru" name="baru" required minlength="12" autocomplete="new-password">
  <label class="form-label" for="ulang">Ulangi sandi baru</label><input class="form-control" type="password" id="ulang" name="ulang" required autocomplete="new-password">
  <button class="btn btn-utama mt-3" type="submit">Simpan</button>
</form>
<?php admin_kaki();

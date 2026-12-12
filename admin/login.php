<?php
declare(strict_types=1);
require __DIR__ . '/_inti.php';

if (pengguna()) {
    redirect('index.php');
}
$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $email = mb_strtolower(teks('email', 190));
    $sandi = is_string($_POST['sandi'] ?? null) ? $_POST['sandi'] : '';
    // Maksimal 5 percobaan per 15 menit per perangkat
    if (!batas('login', 5, 900)) {
        $galat = 'Terlalu banyak percobaan. Tunggu 15 menit.';
    } else {
        $u = q('SELECT id, sandi_hash FROM pengguna WHERE email = ? AND aktif = 1', [$email])->fetch();
        // Tetap jalankan password_verify meski email tak ada, supaya waktu respons sama
        $hash = $u['sandi_hash'] ?? '$2y$10$zMyjmwYOV9akudydoZcgVuhPUn2fb.G0vZvCZbNpoZiWdftBt/G0u';
        if (password_verify($sandi, $hash) && $u) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id'];
            $_SESSION['aktif'] = time();
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                q('UPDATE pengguna SET sandi_hash = ? WHERE id = ?', [password_hash($sandi, PASSWORD_DEFAULT), $u['id']]);
            }
            q('UPDATE pengguna SET login_terakhir = ? WHERE id = ?', [sekarang(), $u['id']]);
            batas_reset('login');
            catat('login');
            redirect('index.php');
        }
        $galat = 'Email atau sandi salah.';
    }
}
admin_kepala('Masuk', '', null);
?>
<form method="post" class="panel login-box">
  <h1 class="h3">Masuk tim</h1>
  <?= csrf_field() ?>
  <?php if ($galat): ?><div class="alert alert-danger"><?= e($galat) ?></div><?php endif; ?>
  <label class="form-label" for="email">Email</label>
  <input class="form-control" type="email" id="email" name="email" required autocomplete="username">
  <label class="form-label" for="sandi">Sandi</label>
  <input class="form-control" type="password" id="sandi" name="sandi" required autocomplete="current-password">
  <button class="btn btn-utama w-100 mt-3" type="submit">Masuk</button>
</form>
<?php admin_kaki();

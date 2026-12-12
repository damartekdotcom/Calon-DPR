<?php
/**
 * Inti aplikasi: konfigurasi, sesi, koneksi database, keamanan dan helper.
 * Semua halaman memanggil: require __DIR__ . '/inc/app.php';
 */
declare(strict_types=1);

const APP_VERSI = '1.0.0';
define('ROOT', dirname(__DIR__));

$cfgFile = __DIR__ . '/config.php';
if (!is_file($cfgFile)) {
    http_response_code(500);
    exit('Konfigurasi belum ada. Salin inc/config.contoh.php menjadi inc/config.php lalu isi.');
}
$CFG = require $cfgFile;
date_default_timezone_set($CFG['zona_waktu'] ?? 'Asia/Jakarta');
mb_internal_encoding('UTF-8');

// ---------- Header keamanan ----------
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' https://cdn.jsdelivr.net; font-src 'self' https://cdn.jsdelivr.net; script-src 'self' https://cdn.jsdelivr.net; frame-src https://www.youtube-nocookie.com; form-action 'self'; base-uri 'self'; frame-ancestors 'none'");
if ($https) {
    header('Strict-Transport-Security: max-age=31536000');
}

// ---------- Sesi aman ----------
session_name('caleg_sid');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

// ---------- Database ----------
function db(): PDO
{
    static $pdo = null;
    global $CFG;
    if ($pdo === null) {
        $pdo = new PDO($CFG['db_dsn'], $CFG['db_user'] ?? null, $CFG['db_pass'] ?? null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

/** Jalankan query dengan prepared statement. */
function q(string $sql, array $p = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st;
}

function sekarang(): string
{
    return date('Y-m-d H:i:s');
}

// ---------- Escape & input ----------
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Ambil teks dari POST: dipangkas, karakter kontrol dibuang, dibatasi panjangnya. */
function teks(string $kunci, int $maks = 255): string
{
    $v = $_POST[$kunci] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    $v = trim($v);
    return mb_substr($v, 0, $maks);
}

/** Paragraf aman: escape dulu, baru baris baru jadi <br>. */
function paragraf(?string $s): string
{
    return nl2br(e($s));
}

function idGet(string $k = 'id'): int
{
    $v = filter_input(INPUT_GET, $k, FILTER_VALIDATE_INT);
    return $v ? (int)$v : 0;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_cek(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        http_response_code(400);
        exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

// ---------- Pembatasan akses (rate limit) ----------
function ip_hash(): string
{
    global $CFG;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    // IP tidak pernah disimpan mentah; hanya hash berkunci (data minimal, UU PDP).
    return hash_hmac('sha256', $ip, (string)$CFG['rahasia']);
}

/** true jika masih boleh; mencatat percobaan. */
function batas(string $nama, int $maks, int $detik): bool
{
    $kunci = $nama . ':' . substr(ip_hash(), 0, 40);
    $now = time();
    q('DELETE FROM batas_akses WHERE waktu < ?', [$now - 86400]);
    $n = (int)q('SELECT COUNT(*) FROM batas_akses WHERE kunci = ? AND waktu > ?', [$kunci, $now - $detik])->fetchColumn();
    if ($n >= $maks) {
        return false;
    }
    q('INSERT INTO batas_akses (kunci, waktu) VALUES (?, ?)', [$kunci, $now]);
    return true;
}

function batas_reset(string $nama): void
{
    q('DELETE FROM batas_akses WHERE kunci = ?', [$nama . ':' . substr(ip_hash(), 0, 40)]);
}

// ---------- Pengaturan ----------
function atur(string $k, string $bawaan = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (q('SELECT kunci, nilai FROM pengaturan')->fetchAll() as $r) {
            $cache[$r['kunci']] = (string)$r['nilai'];
        }
    }
    return $cache[$k] ?? $bawaan;
}

function atur_simpan(string $k, string $v): void
{
    // REPLACE INTO berjalan di MySQL/MariaDB (dan SQLite untuk uji coba)
    q('REPLACE INTO pengaturan (kunci, nilai) VALUES (?, ?)', [$k, $v]);
}

/**
 * Peran: 'calon' (belum duduk di DPR) atau 'anggota' (petahana / sudah menjabat).
 * Fase dihitung dari tanggal yang diisi admin:
 *  - 'kampanye' : di dalam masa kampanye resmi KPU -> nomor urut, logo partai, ajakan memilih boleh tampil
 *  - 'tenang'   : masa tenang s.d. hari pemungutan -> semua materi kampanye disembunyikan otomatis
 *  - 'biasa'    : di luar masa kampanye -> hanya profil, kegiatan, rekam jejak, aspirasi; TANPA ajakan memilih
 */
function peran(): string
{
    return atur('peran', 'calon') === 'anggota' ? 'anggota' : 'calon';
}

function fase(?int $t = null): string
{
    $t = $t ?? time();
    $jam = function (string $k, string $j): int {
        $v = atur($k);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? (strtotime($v . ' ' . $j) ?: 0) : 0;
    };
    $mulai = $jam('kampanye_mulai', '00:00:00');
    $selesai = $jam('kampanye_selesai', '23:59:59');
    $coblos = $jam('hari_pemungutan', '23:59:59');
    if ($mulai && $selesai && $t >= $mulai && $t <= $selesai) {
        return 'kampanye';
    }
    if ($selesai && $coblos && $t > $selesai && $t <= $coblos) {
        return 'tenang';
    }
    return 'biasa';
}

function boleh_kampanye(): bool
{
    return fase() === 'kampanye';
}

function warna(): string
{
    $w = atur('warna_utama', '#14406e');
    return preg_match('/^#[0-9a-fA-F]{6}$/', $w) ? $w : '#14406e';
}

function gambar_url(?string $file): string
{
    if (!$file || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $file)) {
        return '';
    }
    return url('uploads/' . $file);
}

function url(string $p = ''): string
{
    $base = rtrim($GLOBALS['URL_DASAR'] ?? '', '/');
    return ($base === '' ? '' : $base . '/') . ltrim($p, '/');
}

/** Hanya terima tautan video YouTube, simpan ID-nya saja. */
function youtube_id(string $u): string
{
    if (preg_match('~^https://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $u, $m)) {
        return $m[1];
    }
    return '';
}

/** Simpan unggahan gambar dengan aman. Mengembalikan nama file baru atau '' bila tidak ada / gagal. */
function unggah_gambar(string $field, ?string &$galat = null): string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        $galat = 'Unggahan gagal.';
        return '';
    }
    if ($f['size'] > 3 * 1024 * 1024) {
        $galat = 'Gambar maksimal 3 MB.';
        return '';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? '';
    if ($ext === '' || @getimagesize($f['tmp_name']) === false) {
        $galat = 'Hanya JPG, PNG atau WEBP.';
        return '';
    }
    $nama = bin2hex(random_bytes(16)) . '.' . $ext;
    // Tulis ulang gambar lewat GD bila ada: membuang metadata (lokasi GPS kamera, dsb.)
    $tujuan = ROOT . '/uploads/' . $nama;
    if (function_exists('imagecreatefromstring')) {
        $img = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
        if ($img !== false) {
            $ok = match ($ext) {
                'jpg' => imagejpeg($img, $tujuan, 85),
                'png' => imagepng($img, $tujuan, 6),
                'webp' => imagewebp($img, $tujuan, 85),
            };
            imagedestroy($img);
            if ($ok) {
                return $nama;
            }
        }
    }
    if (!move_uploaded_file($f['tmp_name'], $tujuan)) {
        $galat = 'Gagal menyimpan gambar.';
        return '';
    }
    return $nama;
}

function hapus_gambar(?string $file): void
{
    if ($file && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $file) && is_file(ROOT . '/uploads/' . $file)) {
        @unlink(ROOT . '/uploads/' . $file);
    }
}

function tgl(?string $s, bool $jam = false): string
{
    if (!$s) {
        return '';
    }
    $t = strtotime($s);
    if (!$t) {
        return '';
    }
    $bln = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $o = date('j', $t) . ' ' . $bln[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
    return $jam ? $o . ', ' . date('H.i', $t) : $o;
}

function redirect(string $ke): never
{
    header('Location: ' . $ke);
    exit;
}

function flash(?string $pesan = null): ?string
{
    if ($pesan !== null) {
        $_SESSION['flash'] = $pesan;
        return null;
    }
    $p = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $p;
}

// ---------- Admin ----------
function pengguna(): ?array
{
    if (empty($_SESSION['uid'])) {
        return null;
    }
    // Sesi admin berakhir setelah 2 jam tanpa aktivitas
    if (time() - (int)($_SESSION['aktif'] ?? 0) > 7200) {
        $_SESSION = [];
        return null;
    }
    $_SESSION['aktif'] = time();
    static $u = false;
    if ($u === false) {
        $u = q('SELECT id, nama, email, peran FROM pengguna WHERE id = ? AND aktif = 1', [(int)$_SESSION['uid']])->fetch() ?: null;
    }
    return $u;
}

function wajib_login(string $peran = 'staf'): array
{
    $u = pengguna();
    if (!$u) {
        redirect('login.php');
    }
    if ($peran === 'admin' && $u['peran'] !== 'admin') {
        http_response_code(403);
        exit('Hanya admin.');
    }
    return $u;
}

function catat(string $aksi, string $detail = ''): void
{
    $u = pengguna();
    q('INSERT INTO log_admin (pengguna_id, aksi, detail, waktu) VALUES (?, ?, ?, ?)',
        [$u['id'] ?? null, mb_substr($aksi, 0, 60), mb_substr($detail, 0, 255), sekarang()]);
}

$URL_DASAR = '';

/** Angka ringkas untuk rekam jejak (dihitung langsung dari data, bukan diketik manual). */
function statistik(): array
{
    $a = q("SELECT COUNT(*) total, SUM(CASE WHEN status='selesai' THEN 1 ELSE 0 END) selesai, SUM(CASE WHEN status IN ('diproses','diteruskan') THEN 1 ELSE 0 END) proses FROM aspirasi")->fetch();
    return [
        'aspirasi' => (int)($a['total'] ?? 0),
        'selesai' => (int)($a['selesai'] ?? 0),
        'proses' => (int)($a['proses'] ?? 0),
        'reses' => (int)q("SELECT COUNT(*) FROM kegiatan WHERE jenis='reses' AND tampil=1")->fetchColumn(),
        'kegiatan' => (int)q('SELECT COUNT(*) FROM kegiatan WHERE tampil=1')->fetchColumn(),
        'tercapai' => (int)q("SELECT COUNT(*) FROM capaian WHERE status='tercapai' AND tampil=1")->fetchColumn(),
    ];
}

const KATEGORI_ASPIRASI = [
    'infrastruktur' => 'Jalan, jembatan & infrastruktur',
    'pendidikan' => 'Pendidikan',
    'kesehatan' => 'Layanan kesehatan',
    'ekonomi' => 'Ekonomi, UMKM & pekerjaan',
    'pertanian' => 'Pertanian, perikanan & nelayan',
    'sosial' => 'Bantuan & layanan sosial',
    'lingkungan' => 'Lingkungan & bencana',
    'hukum' => 'Hukum & pelayanan publik',
    'lainnya' => 'Lainnya',
];

const STATUS_ASPIRASI = [
    'baru' => ['Diterima', 'secondary'],
    'diproses' => ['Sedang dipelajari', 'warning'],
    'diteruskan' => ['Diteruskan ke instansi terkait', 'info'],
    'selesai' => ['Selesai ditindaklanjuti', 'success'],
    'ditolak' => ['Tidak dapat ditindaklanjuti', 'danger'],
];

const JENIS_CAPAIAN = [
    'legislasi' => ['Legislasi', 'journal-text'],
    'anggaran' => ['Anggaran untuk dapil', 'cash-stack'],
    'pengawasan' => ['Pengawasan', 'binoculars'],
    'program' => ['Program di dapil', 'people'],
];

const STATUS_CAPAIAN = [
    'diperjuangkan' => 'Sedang diperjuangkan',
    'berjalan' => 'Berjalan',
    'tercapai' => 'Tercapai',
];

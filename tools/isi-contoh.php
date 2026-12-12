<?php
/**
 * Isi data CONTOH supaya tampilan bisa dicoba. Jalankan dari terminal: php tools/isi-contoh.php [calon|anggota]
 * Semua nama, partai dan angka di sini fiktif. Hapus/ganti sebelum situs dibuka untuk umum.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require dirname(__DIR__) . '/inc/app.php';
$mode = ($argv[1] ?? 'anggota') === 'calon' ? 'calon' : 'anggota';

foreach ([
    'peran' => $mode,
    'nama' => 'Dr. Rahmat Contoh, S.T.',
    'gelar_jabatan' => $mode === 'anggota' ? 'Anggota DPR RI, Komisi V' : 'Calon Anggota DPR RI',
    'partai' => 'Partai Contoh',
    'dapil' => 'Dapil Contoh I',
    'slogan' => 'Kerja nyata untuk jalan desa, sekolah, dan petani.',
    'bio' => "Lahir dan besar di kabupaten di dapil ini. Insinyur sipil, 15 tahun membangun jalan dan irigasi desa.\nAktif di organisasi petani dan koperasi.",
    'visi' => 'Dapil yang terhubung, petani yang berdaya, dan sekolah yang layak di setiap desa.',
    'kampanye_mulai' => '', 'kampanye_selesai' => '', 'hari_pemungutan' => '',
    'nomor_urut' => '3',
    'email_publik' => 'aspirasi@contoh.id',
    'alamat_posko' => 'Rumah Aspirasi, Jl. Contoh No. 1',
    'akun_resmi' => "Instagram @rahmatcontoh|https://instagram.com/contoh\nYouTube Rahmat Contoh|https://youtube.com/@contoh",
    'pengelola_data' => 'Tim Rumah Aspirasi Rahmat Contoh, Jl. Contoh No. 1, aspirasi@contoh.id',
] as $k => $v) { atur_simpan($k, $v); }

foreach (['misi', 'program', 'agenda', 'kegiatan', 'capaian', 'aspirasi'] as $t) { q("DELETE FROM $t"); }
foreach (['Memperjuangkan anggaran jalan dan jembatan desa yang rusak.', 'Mendorong bantuan alat dan pupuk tepat sasaran bagi petani.', 'Mengawal perbaikan ruang kelas dan beasiswa pendidikan.', 'Membuka layanan aspirasi yang bisa dipantau warga.'] as $i => $m) {
    q('INSERT INTO misi (isi, urutan) VALUES (?, ?)', [$m, $i]);
}
foreach ([
    ['Jalan desa mantap', 'Usulkan perbaikan ruas jalan rusak lewat aspirasi desa.', 'Mengawal usulan perbaikan jalan kabupaten dan desa ke kementerian mitra Komisi V.', 'signpost-split'],
    ['Petani berdaya', 'Irigasi, alat tani, dan harga gabah.', 'Mendorong program irigasi kecil dan pendampingan kelompok tani.', 'flower1'],
    ['Sekolah layak', 'Ruang kelas dan beasiswa.', 'Mengawal rehabilitasi ruang kelas dan informasi beasiswa resmi pemerintah.', 'mortarboard'],
    ['Layanan aspirasi terbuka', 'Setiap aspirasi punya kode pantau.', 'Semua aspirasi dicatat, ditindaklanjuti, dan hasilnya bisa dicek warga.', 'chat-heart'],
] as $i => $p) {
    q('INSERT INTO program (judul, ringkasan, isi, ikon, urutan, tampil) VALUES (?,?,?,?,?,1)', [$p[0], $p[1], $p[2], $p[3], $i]);
}
$d = fn(int $n) => date('Y-m-d', strtotime("$n days"));
q('INSERT INTO agenda (judul, jenis, tempat, mulai, keterangan, tampil) VALUES (?,?,?,?,?,1)', ['Serap aspirasi petani', 'reses', 'Balai Desa Sukamaju', $d(5) . ' 09:00:00', 'Terbuka untuk kelompok tani.']);
q('INSERT INTO agenda (judul, jenis, tempat, mulai, keterangan, tampil) VALUES (?,?,?,?,?,1)', ['Dialog guru honorer', 'kegiatan', 'Aula Kecamatan Sukarame', $d(12) . ' 13:00:00', '']);
foreach ([
    ['Reses: dialog dengan warga Sukamaju', 'reses', -9, 'Balai Desa Sukamaju', '120 warga hadir. Keluhan utama: jalan poros desa rusak 3 km dan irigasi tersier tersumbat. Usulan sudah dicatat dan diteruskan.'],
    ['Kunjungan kerja ke bendung irigasi', 'kunjungan', -20, 'Kec. Sukarame', 'Meninjau bendung yang bocor bersama balai wilayah sungai.'],
    ['Reses: pertemuan guru dan komite sekolah', 'reses', -40, 'SD Negeri Contoh 2', 'Tiga ruang kelas rusak berat. Data dikirim ke dinas pendidikan kabupaten.'],
] as $k) {
    q('INSERT INTO kegiatan (judul, jenis, tanggal, lokasi, isi, tampil) VALUES (?,?,?,?,?,1)', [$k[0], $k[1], $d($k[2]), $k[3], $k[4]]);
}
if ($mode === 'anggota') {
    foreach ([
        ['anggaran', 'Perbaikan jalan poros Sukamaju sepanjang 3 km', 'Masuk usulan program kementerian mitra dan dikerjakan tahun ini.', 'tercapai'],
        ['legislasi', 'Ikut membahas RUU tentang jalan', 'Mengusulkan pasal pemeliharaan jalan desa.', 'berjalan'],
        ['pengawasan', 'Rapat kerja soal keterlambatan proyek irigasi', 'Meminta jadwal penyelesaian tertulis.', 'tercapai'],
        ['program', 'Pendampingan 12 kelompok tani', 'Pelatihan pupuk organik bersama penyuluh.', 'diperjuangkan'],
    ] as $c) {
        q('INSERT INTO capaian (jenis, judul, keterangan, status, tanggal, sumber, tampil) VALUES (?,?,?,?,?,?,1)', [$c[0], $c[1], $c[2], $c[3], $d(-30), '']);
    }
}
$kat = array_keys(KATEGORI_ASPIRASI);
$st = ['selesai', 'selesai', 'diproses', 'diteruskan', 'baru', 'selesai'];
for ($i = 0; $i < 18; $i++) {
    q('INSERT INTO aspirasi (kode, nama, kontak, wilayah, kategori, isi, status, tanggapan, ip_hash, setuju_pada, dibuat) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [
        'ACONTOH' . str_pad((string)$i, 3, '0', STR_PAD_LEFT), '', '', 'Kec. Contoh ' . ($i % 4 + 1), $kat[$i % 5], 'Contoh aspirasi warga nomor ' . ($i + 1) . ' tentang masalah di desa.',
        $st[$i % 6], $st[$i % 6] === 'selesai' ? 'Sudah ditindaklanjuti bersama dinas terkait.' : null, str_repeat('0', 64), sekarang(), date('Y-m-d H:i:s', strtotime('-' . $i . ' days')),
    ]);
}
echo "Data contoh ($mode) diisi.\n";

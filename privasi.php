<?php
declare(strict_types=1);
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/tampilan.php';
$bulan = (int)atur('simpan_aspirasi_bulan', '24');
kepala('Kebijakan privasi');
?>
<h1 class="judul-hal">Kebijakan privasi</h1>
<div class="panel teks-panjang">
  <p>Halaman ini menjelaskan cara kami memproses data pribadi Anda sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>
  <h2>Siapa pengelola data</h2>
  <p><?= paragraf(atur('pengelola_data')) ?></p>
  <h2>Data yang kami minta</h2>
  <ul>
    <li>Wilayah (kecamatan, desa/kelurahan), bidang dan isi aspirasi: wajib, untuk menindaklanjuti aspirasi.</li>
    <li>Nama dan nomor HP atau email: tidak wajib, hanya untuk menghubungi Anda soal aspirasi tersebut.</li>
    <li>Alamat IP Anda tidak kami simpan. Kami hanya menyimpan sandi acak dari alamat itu untuk mencegah spam.</li>
  </ul>
  <p>Kami tidak meminta NIK, nomor KK, pilihan politik, agama, atau data kesehatan, dan kami tidak memakai cookie pelacak atau iklan.</p>
  <h2>Untuk apa data dipakai</h2>
  <p>Hanya untuk mencatat, menindaklanjuti, dan melaporkan aspirasi. Laporan ke publik hanya berupa angka per bidang, tanpa nama. Data tidak dijual, tidak dibagikan ke pihak lain untuk kepentingan komersial, dan tidak dipakai untuk mengirim pesan kampanye.</p>
  <p>Bila aspirasi perlu diteruskan ke instansi pemerintah, yang kami teruskan adalah isi masalah dan lokasinya. Nama dan kontak Anda hanya ikut diteruskan bila Anda menyetujuinya.</p>
  <h2>Berapa lama disimpan</h2>
  <p>Paling lama <?= $bulan ?> bulan sejak dikirim, lalu dihapus.</p>
  <h2>Hak Anda</h2>
  <p>Anda berhak mendapat informasi, memperbaiki data, mendapat salinan, meminta penghapusan, dan menarik persetujuan (UU 27/2022 Pasal 5 sampai 9). Hubungi kami di <?= e(atur('email_publik') ?: 'kontak resmi di halaman Profil') ?> dengan menyebutkan kode aspirasi Anda.</p>
  <h2>Keamanan</h2>
  <p>Akses data dibatasi untuk tim yang ditunjuk, dengan akun bersandi dan catatan aktivitas. Situs memakai sambungan terenkripsi (https).</p>
</div>
<?php kaki();

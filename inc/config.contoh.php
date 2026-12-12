<?php
// SALIN file ini menjadi config.php lalu isi. JANGAN upload config.php ke tempat publik lain.
return [
    // [ISI] Koneksi MySQL / MariaDB. Satu calon = satu database (data tiap calon terpisah).
    'db_dsn'  => 'mysql:host=localhost;dbname=ISI_NAMA_DATABASE;charset=utf8mb4',
    'db_user' => 'ISI_USER_DATABASE',
    'db_pass' => 'ISI_SANDI_DATABASE',

    // [ISI] Alamat situs tanpa garis miring di akhir, wajib https, contoh: https://calon.contoh.id
    'base_url' => 'https://ISI-DOMAIN-ANDA',

    // [ISI] Rahasia acak panjang (minimal 32 karakter). Dipakai untuk menyamarkan alamat IP.
    // Buat dengan: php -r "echo bin2hex(random_bytes(32));"
    'rahasia' => 'GANTI_DENGAN_RAHASIA_ACAK_PANJANG',

    // [ISI] Kode sekali pakai untuk install.php. Hapus install.php setelah admin pertama dibuat.
    'kode_install' => 'GANTI_KODE_INSTALL',

    'zona_waktu' => 'Asia/Jakarta',
];

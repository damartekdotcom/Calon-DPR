# Aplikasi Calon & Anggota DPR

Situs gaya aplikasi HP (PHP 8 + MySQL + Bootstrap 5) untuk **calon anggota DPR** dan **anggota DPR yang sedang menjabat** (petahana yang ingin dipilih lagi). Satu kode bisa dipakai banyak orang: **satu orang = satu salinan folder + satu database**, jadi data warga tiap orang terpisah.

## Fitur

**Halaman publik**
- Beranda: foto, nama, dapil, kalimat singkat, menu ikon, kegiatan terbaru, agenda terdekat.
- Profil: riwayat, visi & misi (untuk petahana: visi periode berikutnya), kontak dan akun resmi.
- Program kerja (bisa dibuka-tutup).
- Rekam jejak (mode anggota): angka aspirasi diterima/selesai/diproses dan jumlah laporan reses **dihitung otomatis dari data**, aspirasi per bidang, capaian legislasi/anggaran/pengawasan/program dengan status dan tautan sumber.
- Agenda & kegiatan: laporan reses, kunjungan kerja, foto, video YouTube.
- Aspirasi warga: formulir dengan persetujuan data, kode pantau (mis. `A7KQ2M9XRT`), cek status dan tanggapan tim.
- Kebijakan privasi otomatis dari pengaturan.

**Panel tim** (`/admin`)
- Ringkasan + pengingat aturan kampanye.
- Kelola aspirasi: saring, ubah status, tulis tanggapan, hapus atas permintaan warga, hapus otomatis data lewat masa simpan.
- Kelola kegiatan/reses, agenda, capaian, program, misi.
- Pengaturan: mode (calon/anggota), identitas, warna, foto, jadwal kampanye, kontak.
- Tim: peran admin dan staf, nonaktifkan akun, catatan aktivitas.

## Mode dan masa kampanye (otomatis)

| Keadaan | Yang tampil |
|---|---|
| Di luar masa kampanye | Profil, program, kegiatan, rekam jejak, aspirasi. **Tanpa** nomor urut, logo partai, ajakan memilih, agenda jenis "kampanye". |
| Masa kampanye (tanggal dari KPU) | Ditambah nomor urut, logo partai, kalimat ajakan, agenda kampanye, catatan "materi kampanye". |
| Masa tenang s.d. hari pemungutan | Semua materi kampanye disembunyikan lagi + pita "masa tenang". |

Isi tiga tanggal di **Admin > Pengaturan > Masa kampanye**. Kalau dikosongkan, situs selalu dalam keadaan "di luar masa kampanye" (paling aman).

## Cara pasang di hosting (cPanel)

1. Buat database MySQL + user di cPanel. Impor `database.sql` lewat phpMyAdmin.
2. Upload isi folder ini ke `public_html` (atau subdomain, mis. `calon.domainanda.id`). Pastikan **SSL/https aktif**.
3. Salin `inc/config.contoh.php` menjadi `inc/config.php`, isi database, alamat situs, `rahasia` (acak panjang) dan `kode_install`.
4. Buka `https://domain-anda/install.php`, masukkan kode install, buat admin pertama.
5. **Hapus `install.php` dari server.**
6. Masuk ke `https://domain-anda/admin/login.php`, isi Pengaturan, foto, visi misi, program.
7. Pastikan folder `uploads/` bisa ditulis (izin 755).

Untuk orang kedua: ulangi dengan folder dan database baru.

Server Apache: file `.htaccess` sudah menutup folder `inc/` dan mematikan PHP di `uploads/`. Kalau server memakai Nginx, buat aturan yang sama (tolak `/inc/`, jangan jalankan PHP di `/uploads/`).

## Keamanan yang sudah ada

- Semua query memakai prepared statement (PDO, tanpa emulasi).
- Token CSRF di setiap formulir, sesi cookie `HttpOnly` + `SameSite` + `Secure` (saat https), ID sesi diganti saat login, sesi habis setelah 2 jam diam.
- Sandi di-hash `password_hash`, minimal 12 karakter, percobaan login dibatasi 5 kali per 15 menit.
- Batas kirim aspirasi 3 kali per jam per perangkat, cek kode 20 kali per 10 menit, kolom jebakan bot, tolak isian kurang dari 3 detik.
- Semua keluaran di-escape; header keamanan (CSP, X-Frame-Options, nosniff, HSTS).
- Unggahan: hanya JPG/PNG/WEBP maks 3 MB, dicek isi filenya, nama acak, ditulis ulang lewat GD (metadata seperti lokasi GPS foto terbuang), PHP dimatikan di `uploads/`.
- Video hanya dari YouTube (disimpan ID-nya saja, diputar lewat youtube-nocookie).
- Peran admin/staf, catatan aktivitas tim.

## Pelindungan data pribadi (UU 27/2022)

- Data minimal: wilayah, bidang, isi aspirasi wajib; nama dan kontak tidak wajib. Tidak meminta NIK, KK, pilihan politik, agama, kesehatan.
- Persetujuan eksplisit dicatat waktunya (`setuju_pada`), tujuan dan masa simpan tertulis di formulir.
- IP tidak disimpan mentah (hanya HMAC untuk anti-spam).
- Publik hanya melihat angka per bidang, tanpa nama.
- Tidak ada fitur ekspor massal data warga.
- Masa simpan bisa diatur (bawaan 24 bulan) + tombol hapus data lama.

## Data contoh untuk mencoba

`php tools/isi-contoh.php anggota` (atau `calon`) dari terminal mengisi data fiktif. **Jangan jalankan di situs yang sudah berisi data asli**, karena isi misi, program, agenda, kegiatan, capaian dan aspirasi akan diganti.

## Yang masih placeholder

- Semua nilai bertanda `[CONTOH]` di `database.sql` dan isian `inc/config.php`.
- Ikon aplikasi `assets/ikon-192.png` (gambar sederhana, ganti dengan logo/foto).
- Isi kebijakan privasi mengikuti pengaturan; minta tim hukum membacanya.

## Batasan

- Belum ada notifikasi WhatsApp/email saat aspirasi masuk.
- Belum ada fitur relawan/donasi. Sengaja tidak dibuat: donasi kampanye punya aturan dana kampanye sendiri, dan data relawan menambah risiko data pribadi.

-- Aplikasi Calon & Anggota DPR - skema MySQL 8 / MariaDB 10.4+
-- Satu calon/anggota = satu database. Impor file ini lewat phpMyAdmin.
SET NAMES utf8mb4;

CREATE TABLE pengaturan (
  kunci VARCHAR(60) PRIMARY KEY,
  nilai TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pengguna (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  sandi_hash VARCHAR(255) NOT NULL,
  peran ENUM('admin','staf') NOT NULL DEFAULT 'staf',
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  dibuat DATETIME NOT NULL,
  login_terakhir DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE misi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  isi TEXT NOT NULL,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE program (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(150) NOT NULL,
  ringkasan VARCHAR(255) NOT NULL DEFAULT '',
  isi TEXT NOT NULL,
  ikon VARCHAR(40) NOT NULL DEFAULT 'star',
  urutan INT NOT NULL DEFAULT 0,
  tampil TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE agenda (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(150) NOT NULL,
  jenis ENUM('kegiatan','reses','kampanye') NOT NULL DEFAULT 'kegiatan',
  tempat VARCHAR(150) NOT NULL DEFAULT '',
  mulai DATETIME NOT NULL,
  keterangan TEXT NOT NULL,
  tampil TINYINT(1) NOT NULL DEFAULT 1,
  INDEX (mulai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kegiatan (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(150) NOT NULL,
  jenis ENUM('kegiatan','reses','kunjungan') NOT NULL DEFAULT 'kegiatan',
  tanggal DATE NOT NULL,
  lokasi VARCHAR(150) NOT NULL DEFAULT '',
  isi TEXT NOT NULL,
  gambar VARCHAR(60) NULL,
  video_id VARCHAR(11) NULL,
  tampil TINYINT(1) NOT NULL DEFAULT 1,
  INDEX (tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE capaian (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  jenis ENUM('legislasi','anggaran','pengawasan','program') NOT NULL DEFAULT 'program',
  judul VARCHAR(150) NOT NULL,
  keterangan TEXT NOT NULL,
  status ENUM('diperjuangkan','berjalan','tercapai') NOT NULL DEFAULT 'berjalan',
  tanggal DATE NULL,
  sumber VARCHAR(255) NOT NULL DEFAULT '',
  tampil TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE aspirasi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode CHAR(10) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL DEFAULT '',
  kontak VARCHAR(100) NOT NULL DEFAULT '',
  wilayah VARCHAR(120) NOT NULL,
  kategori VARCHAR(40) NOT NULL,
  isi TEXT NOT NULL,
  status ENUM('baru','diproses','diteruskan','selesai','ditolak') NOT NULL DEFAULT 'baru',
  tanggapan TEXT NULL,
  ip_hash CHAR(64) NOT NULL,
  setuju_pada DATETIME NOT NULL,
  dibuat DATETIME NOT NULL,
  diubah DATETIME NULL,
  INDEX (status), INDEX (dibuat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE batas_akses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kunci VARCHAR(100) NOT NULL,
  waktu INT UNSIGNED NOT NULL,
  INDEX (kunci, waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE log_admin (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengguna_id INT UNSIGNED NULL,
  aksi VARCHAR(60) NOT NULL,
  detail VARCHAR(255) NOT NULL DEFAULT '',
  waktu DATETIME NOT NULL,
  INDEX (waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pengaturan awal. SEMUA nilai di bawah adalah CONTOH: ganti lewat menu Admin > Pengaturan.
INSERT INTO pengaturan (kunci, nilai) VALUES
('peran','calon'),
('nama','[CONTOH] Nama Lengkap Calon'),
('gelar_jabatan','Calon Anggota DPR RI'),
('partai','[CONTOH] Nama Partai'),
('nomor_urut',''),
('dapil','[CONTOH] Dapil Provinsi X'),
('slogan','[CONTOH] Kalimat singkat tentang diri Anda'),
('bio','[CONTOH] Riwayat singkat: pendidikan, pekerjaan, pengalaman organisasi.'),
('visi','[CONTOH] Visi Anda dalam satu kalimat.'),
('foto',''),
('logo_partai',''),
('warna_utama','#14406e'),
('kampanye_mulai',''),
('kampanye_selesai',''),
('hari_pemungutan',''),
('ajakan',''),
('email_publik',''),
('akun_resmi',''),
('alamat_posko',''),
('pengelola_data','[CONTOH] Tim Nama Calon, alamat surat, email'),
('simpan_aspirasi_bulan','24');

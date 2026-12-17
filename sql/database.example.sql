-- =============================================================
-- SIM-Surat Perekonomian - Database Schema
-- Berdasarkan struktur database masjokow_ams yang sudah ada,
-- dengan penambahan tbl_user dan kolom status pada tbl_disposisi
-- =============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `masjokow_ams` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `masjokow_ams`;

-- --------------------------------------------------------
-- Tabel: tbl_user
-- Disesuaikan persis dengan struktur tbl_user yang sudah Anda gunakan
-- (username, password, nama, nip, admin).
-- kolom `password` dilebarkan dari varchar(35) -> varchar(255) agar
-- muat menyimpan hash bcrypt modern (60 karakter). Hash MD5 lama
-- (32 karakter) tetap didukung penuh oleh aplikasi dan akan otomatis
-- di-upgrade ke bcrypt saat pemilik akun berhasil login.
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_user`;
CREATE TABLE `tbl_user` (
  `id_user` tinyint(2) NOT NULL,
  `username` varchar(30) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama` varchar(50) NOT NULL,
  `nip` varchar(25) NOT NULL,
  `admin` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Isi tabel akun disediakan oleh instalasi masing-masing.
-- Aplikasi memverifikasi login menggunakan hash MD5 ini, lalu otomatis
-- meng-upgrade-nya ke bcrypt begitu pemilik akun berhasil login.
-- Catatan mapping level akses pada kolom `admin`: nilai 1 = Admin
-- (akses penuh termasuk Profil Instansi, Manajemen User, Backup &
-- Restore); selain 1 diperlakukan sebagai Staf (akses terbatas).
-- Data akun, instansi, surat, dan disposisi produksi sengaja tidak disertakan.
-- Buat akun dan isi profil instansi sesuai lingkungan instalasi.

ALTER TABLE `tbl_user` ADD PRIMARY KEY (`id_user`);
ALTER TABLE `tbl_user` ADD INDEX `idx_username` (`username`);
ALTER TABLE `tbl_user` MODIFY `id_user` tinyint(2) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

-- --------------------------------------------------------
-- Tabel: tbl_instansi
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_instansi`;
CREATE TABLE `tbl_instansi` (
  `id_instansi` tinyint(1) NOT NULL AUTO_INCREMENT,
  `institusi` varchar(150) NOT NULL,
  `tahun` varchar(4) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `status` varchar(150) NOT NULL,
  `alamat` varchar(150) NOT NULL,
  `kepsek` varchar(50) NOT NULL,
  `nip` varchar(25) NOT NULL,
  `website` varchar(50) NOT NULL,
  `email` varchar(50) NOT NULL,
  `logo` varchar(250) NOT NULL,
  `id_user` tinyint(2) NOT NULL,
  PRIMARY KEY (`id_instansi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- --------------------------------------------------------
-- Tabel: tbl_klasifikasi
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_klasifikasi`;
CREATE TABLE `tbl_klasifikasi` (
  `id_klasifikasi` int(5) NOT NULL AUTO_INCREMENT,
  `kode` text NOT NULL,
  `nama` text NOT NULL,
  `uraian` mediumtext NOT NULL,
  `id_user` tinyint(2) NOT NULL,
  PRIMARY KEY (`id_klasifikasi`),
  KEY `idx_kode` (`kode`(50))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=2984;

INSERT INTO `tbl_klasifikasi` (`id_klasifikasi`, `kode`, `nama`, `uraian`, `id_user`) VALUES
(2964, '900.1.12.1', 'Anggaran Daerah', 'Anggaran Daerah', 1),
(2965, '900.1.12.2', 'Dukungan Teknis Anggaran Daerah', 'Dukungan Teknis Anggaran Daerah', 1),
(2966, '900.1.13', 'Pendapatan dan Investasi Daerah', 'Pendapatan dan Investasi Daerah', 1),
(2967, '900.1.13.1', 'Pajak Daerah dan Retribusi Daerah', 'Pajak Daerah dan Retribusi Daerah', 1),
(2968, '900.1.13.2', 'Badan Usaha Milik Daerah', 'Badan Usaha Milik Daerah', 1),
(2969, '900.1.13.3', 'Badan Layanan Umum Daerah', 'Badan Layanan Umum Daerah', 1),
(2970, '900.1.13.4', 'Pengelolaan Kekayaan Daerah', 'Pengelolaan Kekayaan Daerah', 1),
(2971, '900.1.13.5', 'Pinjam Dan Obligasi Daerah', 'Pinjam Dan Obligasi Daerah', 1),
(2972, '900.1.14', 'Fasilitasi Dana Perimbangan', 'Fasilitasi Dana Perimbangan', 1),
(2973, '900.1.14.1', 'Fasilitasi Dana Alokasi Umum', 'Fasilitasi Dana Alokasi Umum', 1),
(2974, '900.1.14.2', 'Fasilitasi Dana Alokasi Khusus', 'Fasilitasi Dana Alokasi Khusus', 1),
(2975, '900.1.14.3', 'Dana Bagi Hasil Pajak dan Sumber Daya Alam', 'Dana Bagi Hasil Pajak dan Sumber Daya Alam', 1),
(2976, '900.1.14.4', 'Dana Otonomi Khusus dan Dana Transfer Lainnya', 'Dana Otonomi Khusus dan Dana Transfer Lainnya', 1),
(2977, '900.1.14.5', 'Dukungan Teknis Fasilitasi Dana Perimbangan', 'Dukungan Teknis Fasilitasi Dana Perimbangan', 1),
(2978, '900.1.15', 'Pelaksanaan Dan Pertanggungjawaban Keuangan Daerah', 'Pelaksanaan Dan Pertanggungjawaban Keuangan Daerah', 1),
(2979, '900.1.15.1', 'Akuntansi Dan Pertanggungjawaban Keuangan Daerah', 'Akuntansi Dan Pertanggungjawaban Keuangan Daerah', 1),
(2980, '900.1.15.2', 'Pembinaan Kinerja dan Kapasitas Pengelolaan Keuangan Daerah', 'Pembinaan Kinerja dan Kapasitas Pengelolaan Keuangan Daerah', 1),
(2981, '900.1.15.3', 'Pembinaan dan Evaluasi Pengelolaan Keuangan Daerah', 'Pembinaan dan Evaluasi Pengelolaan Keuangan Daerah', 1),
(2982, '900.1.15.4', 'Kajian Kebijakan dan Bantuan Keterangan Ahli', 'Kajian Kebijakan dan Bantuan Keterangan Ahli', 1),
(2983, '900.1.15.5', 'Data Informasi dan Pengelolaan Keuangan Daerah', 'Data Informasi dan Pengelolaan Keuangan Daerah', 1);

-- --------------------------------------------------------
-- Tabel: tbl_surat_masuk
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_surat_masuk`;
CREATE TABLE `tbl_surat_masuk` (
  `id_surat` int(10) NOT NULL AUTO_INCREMENT,
  `no_agenda` int(10) NOT NULL,
  `tahun` varchar(4) DEFAULT NULL,
  `no_surat` varchar(50) NOT NULL,
  `asal_surat` varchar(250) NOT NULL,
  `isi` mediumtext NOT NULL,
  `kode` varchar(30) NOT NULL,
  `indeks` varchar(30) NOT NULL,
  `tgl_surat` date NOT NULL,
  `tgl_diterima` date NOT NULL,
  `file` varchar(250) NOT NULL,
  `keterangan` varchar(250) NOT NULL,
  `id_user` tinyint(2) NOT NULL,
  PRIMARY KEY (`id_surat`),
  KEY `idx_tahun_agenda` (`tahun`,`no_agenda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=3500;

-- --------------------------------------------------------
-- Tabel: tbl_agenda_surat_masuk
-- --------------------------------------------------------
CREATE TABLE `tbl_agenda_surat_masuk` (
  `id_agenda` int(10) NOT NULL AUTO_INCREMENT,
  `id_surat` int(10) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` varchar(500) NOT NULL DEFAULT '',
  `perihal` text NOT NULL,
  PRIMARY KEY (`id_agenda`),
  UNIQUE KEY `uq_agenda_surat_masuk` (`id_surat`),
  KEY `idx_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- --------------------------------------------------------
-- Tabel: tbl_surat_keluar
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_surat_keluar`;
CREATE TABLE `tbl_surat_keluar` (
  `id_surat` int(10) NOT NULL AUTO_INCREMENT,
  `no_agenda` int(10) NOT NULL,
  `tahun` varchar(4) NOT NULL DEFAULT '',
  `tujuan` varchar(250) NOT NULL,
  `no_surat` varchar(50) NOT NULL,
  `isi` mediumtext NOT NULL,
  `kode` text NOT NULL,
  `tgl_surat` date NOT NULL,
  `tgl_catat` date NOT NULL,
  `file` varchar(250) NOT NULL,
  `keterangan` varchar(250) NOT NULL,
  `id_user` tinyint(2) NOT NULL,
  PRIMARY KEY (`id_surat`),
  KEY `idx_tahun_agenda` (`tahun`,`no_agenda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=18227;


-- --------------------------------------------------------
-- Tabel: tbl_surat_keluar_sp (Surat Keluar SPPD)
-- Struktur identik dengan tbl_surat_keluar, tabel terpisah khusus
-- untuk mencatat Surat Perintah Perjalanan Dinas (SPPD).
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_surat_keluar_sp`;
CREATE TABLE `tbl_surat_keluar_sp` (
  `id_surat` int(10) NOT NULL AUTO_INCREMENT,
  `no_agenda` int(10) NOT NULL,
  `tahun` varchar(4) NOT NULL DEFAULT '',
  `tujuan` varchar(250) NOT NULL,
  `no_surat` varchar(50) NOT NULL,
  `isi` mediumtext NOT NULL,
  `kode` text NOT NULL,
  `tgl_surat` date NOT NULL,
  `tgl_catat` date NOT NULL,
  `file` varchar(250) NOT NULL,
  `keterangan` varchar(250) NOT NULL,
  `id_user` tinyint(2) NOT NULL,
  PRIMARY KEY (`id_surat`),
  KEY `idx_tahun_agenda` (`tahun`,`no_agenda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1;

-- --------------------------------------------------------
-- Tabel: tbl_disposisi (+ kolom status BARU utk tracking)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_disposisi`;
CREATE TABLE `tbl_disposisi` (
  `id_disposisi` int(10) NOT NULL AUTO_INCREMENT,
  `tahun` varchar(4) NOT NULL,
  `tujuan` varchar(250) NOT NULL,
  `isi_disposisi` mediumtext NOT NULL,
  `sifat` varchar(100) NOT NULL,
  `batas_waktu` date NOT NULL,
  `catatan` varchar(250) NOT NULL,
  `id_surat` int(10) NOT NULL,
  `id_user` tinyint(2) NOT NULL,
  `status` enum('Proses','Selesai') NOT NULL DEFAULT 'Proses',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_disposisi`),
  KEY `id_surat` (`id_surat`),
  KEY `idx_status_batas` (`status`,`batas_waktu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=121314855;


ALTER TABLE `tbl_disposisi` MODIFY `id_disposisi` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=121314855;

-- --------------------------------------------------------
-- Kolom tambahan untuk disposisi elektronik (tanda tangan digital)
-- --------------------------------------------------------
ALTER TABLE `tbl_disposisi`
  ADD COLUMN `signed_by` tinyint(2) DEFAULT NULL COMMENT 'id_user penandatangan elektronik',
  ADD COLUMN `signed_at` timestamp NULL DEFAULT NULL COMMENT 'waktu tanda tangan elektronik';

-- --------------------------------------------------------
-- Tabel: tbl_ttd (Tanda Tangan Elektronik)
-- Tabel BARU dan TERPISAH dari tbl_user â€” sengaja tidak menambah kolom
-- apa pun ke tbl_user karena tabel tersebut dipakai bersama aplikasi
-- lain. Setiap user menyimpan satu file gambar tanda tangan (PNG
-- latar transparan disarankan) yang dipakai untuk menandatangani
-- disposisi secara elektronik.
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_ttd`;
CREATE TABLE `tbl_ttd` (
  `id_user` tinyint(2) NOT NULL,
  `file_ttd` varchar(250) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabel: tbl_pengaturan_tte (Aktif/nonaktif TTE Disposisi)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_pengaturan_tte`;
CREATE TABLE `tbl_pengaturan_tte` (
  `id` tinyint(1) NOT NULL DEFAULT 1,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `tbl_pengaturan_tte` (`id`, `aktif`) VALUES (1, 1);

-- --------------------------------------------------------
-- Tabel: tbl_user_settings (Preferensi Tema per User)
-- Tabel BARU dan TERPISAH dari tbl_user (sama alasannya dengan tbl_ttd:
-- tbl_user dipakai bersama aplikasi lain, jadi preferensi tampilan
-- disimpan di sini, tidak menambah kolom apa pun ke tbl_user).
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_user_settings`;
CREATE TABLE `tbl_user_settings` (
  `id_user` tinyint(2) NOT NULL,
  `theme_color` varchar(20) NOT NULL DEFAULT 'indigo',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- --------------------------------------------------------
-- Tabel: tbl_pengaturan_cetak (Margin Cetak Disposisi)
-- Tabel BARU dan TERPISAH, tabel baris tunggal (id selalu 1) mirip pola
-- tbl_instansi â€” menyimpan margin cetak lembar disposisi (dalam cm) agar
-- bisa disesuaikan lewat menu tanpa mengedit kode.
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_pengaturan_cetak`;
CREATE TABLE `tbl_pengaturan_cetak` (
  `id` tinyint(1) NOT NULL DEFAULT 1,
  `margin_atas` decimal(3,2) NOT NULL DEFAULT 0.70,
  `margin_bawah` decimal(3,2) NOT NULL DEFAULT 0.70,
  `margin_kiri` decimal(3,2) NOT NULL DEFAULT 0.70,
  `margin_kanan` decimal(3,2) NOT NULL DEFAULT 0.70,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_pengaturan_cetak` (`id`, `margin_atas`, `margin_bawah`, `margin_kiri`, `margin_kanan`) VALUES
(1, 0.70, 0.70, 0.70, 0.70);

-- --------------------------------------------------------
-- Kolom tambahan: Google Drive untuk lampiran Surat Masuk/Keluar/SPPD.
-- File tetap tersimpan di server (kolom `file` yang sudah ada, tidak
-- diubah), kolom baru ini hanya mencatat salinan cadangan di Google
-- Drive (id file & link) bila fitur diaktifkan.
-- --------------------------------------------------------
ALTER TABLE `tbl_surat_masuk`
  ADD COLUMN `gdrive_file_id` varchar(100) DEFAULT NULL,
  ADD COLUMN `gdrive_link` varchar(500) DEFAULT NULL;

ALTER TABLE `tbl_surat_keluar`
  ADD COLUMN `gdrive_file_id` varchar(100) DEFAULT NULL,
  ADD COLUMN `gdrive_link` varchar(500) DEFAULT NULL;

ALTER TABLE `tbl_surat_keluar_sp`
  ADD COLUMN `gdrive_file_id` varchar(100) DEFAULT NULL,
  ADD COLUMN `gdrive_link` varchar(500) DEFAULT NULL;

-- --------------------------------------------------------
-- Tabel: tbl_pengaturan_gdrive (Integrasi Google Drive)
-- Tabel BARU, baris tunggal (id selalu 1), mirip pola tbl_pengaturan_cetak.
--
-- Mendukung 2 metode otentikasi:
--  - 'oauth'          : akun Google pribadi (Gmail biasa) via OAuth 2.0 â€”
--                       BEKERJA untuk siapa saja, tidak perlu Workspace.
--                       client_secret & refresh_token disimpan di file
--                       terpisah (oauth_file), TIDAK di kolom database.
--  - 'service_account' : Service Account (server-to-server) â€” HANYA bekerja
--                       bila folder tujuan ada di Shared Drive Google
--                       Workspace (berbayar), karena Service Account tidak
--                       punya kuota penyimpanan sendiri di Drive pribadi.
--                       Kredensial JSON disimpan di file terpisah
--                       (credential_file), TIDAK di kolom database.
--
-- File-file sensitif TIDAK disimpan di database (sengaja, demi keamanan)
-- â€” disimpan sebagai file terpisah dibungkus "penjaga" PHP di folder
-- storage/gdrive/ (lihat includes/GoogleDriveClient.php).
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_pengaturan_gdrive`;
CREATE TABLE `tbl_pengaturan_gdrive` (
  `id` tinyint(1) NOT NULL DEFAULT 1,
  `enabled` tinyint(1) NOT NULL DEFAULT 0,
  `only_gdrive` tinyint(1) NOT NULL DEFAULT 0,
  `auth_method` enum('oauth','service_account') NOT NULL DEFAULT 'oauth',
  `folder_id` varchar(100) DEFAULT NULL,
  `credential_file` varchar(255) DEFAULT NULL,
  `client_id` varchar(255) DEFAULT NULL,
  `oauth_file` varchar(255) DEFAULT NULL,
  `connected_email` varchar(255) DEFAULT NULL,
  `last_error` varchar(500) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_pengaturan_gdrive` (`id`, `enabled`, `auth_method`) VALUES
(1, 0, 'oauth');

-- --------------------------------------------------------
-- Tabel: tbl_role_modul (Pengaturan Role per Modul)
-- Tabel BARU dan TERPISAH â€” TIDAK mengubah struktur tbl_user sama sekali
-- (tabel itu dipakai bersama aplikasi lain). Role ditentukan dari nilai
-- kolom `admin` yang sudah ada (lihat adminValueToLevel() di
-- includes/auth.php): 1=admin (selalu akses penuh, tidak diatur di sini),
-- 2=kepala_instansi, selain itu=staf.
--
-- Baris di tabel ini menentukan apakah suatu role boleh mengakses suatu
-- modul (surat_masuk, disposisi, dst). Bila kombinasi role+modul BELUM ada
-- baris di tabel ini, default akses DIIZINKAN (fail-open) â€” lihat
-- bolehAksesModul() di includes/auth.php.
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_role_modul`;
CREATE TABLE `tbl_role_modul` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role` varchar(30) NOT NULL,
  `modul` varchar(50) NOT NULL,
  `boleh_akses` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_modul` (`role`, `modul`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default: Staf tetap akses penuh ke semua modul operasional (sama seperti
-- perilaku aplikasi sebelum fitur Pengaturan Role ada).
INSERT INTO `tbl_role_modul` (`role`, `modul`, `boleh_akses`) VALUES
('staf', 'surat_masuk', 1),
('staf', 'surat_keluar', 1),
('staf', 'surat_keluar_sp', 1),
('staf', 'disposisi', 1),
('staf', 'scan', 1),
('staf', 'laporan', 1),
('staf', 'klasifikasi', 1),
('staf', 'tte_pribadi', 1),
('staf', 'riwayat_versi', 1),
-- Default: Kepala Instansi diberi akses ke modul yang sifatnya
-- pemantauan/oversight (surat masuk-keluar, disposisi, laporan), TANPA
-- akses ke Scan (entri cepat, tugas operasional staf) & Klasifikasi
-- (master data administratif) â€” admin bisa ubah kapan saja lewat menu
-- Pengaturan Role.
('kepala_instansi', 'surat_masuk', 1),
('kepala_instansi', 'surat_keluar', 1),
('kepala_instansi', 'surat_keluar_sp', 1),
('kepala_instansi', 'disposisi', 1),
('kepala_instansi', 'scan', 0),
('kepala_instansi', 'laporan', 1),
('kepala_instansi', 'klasifikasi', 0),
('kepala_instansi', 'tte_pribadi', 1),
('kepala_instansi', 'riwayat_versi', 1);

-- --------------------------------------------------------
-- Tabel: tbl_hari_libur_nasional (kalender persuratan)
CREATE TABLE `tbl_hari_libur_nasional` (
  `tanggal` date NOT NULL,
  `tahun` smallint(5) unsigned NOT NULL,
  `nama` varchar(255) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`tanggal`),
  KEY `idx_tahun` (`tahun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabel: tbl_log_aktivitas (Log Aktivitas User)
-- Tabel BARU dan TERPISAH â€” mencatat setiap kali user mengakses sebuah
-- modul: siapa (id_user + username, username disimpan terpisah/denormalisasi
-- supaya log tetap terbaca meski akun usernya kemudian dihapus), dari IP
-- mana, modul apa, dan kapan. Hanya Admin yang bisa melihat & menghapus
-- (lewat menu Log Aktivitas).
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_log_aktivitas`;
CREATE TABLE `tbl_log_aktivitas` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `modul` varchar(50) DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_waktu` (`waktu`),
  KEY `idx_user` (`id_user`),
  KEY `idx_modul` (`modul`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabel: tbl_pengaturan_skip_otomatis (Skip agenda harian Surat Keluar/SPPD)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_pengaturan_skip_otomatis`;
CREATE TABLE `tbl_pengaturan_skip_otomatis` (
  `modul` varchar(30) NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `jumlah` smallint(5) unsigned NOT NULL DEFAULT 3,
  `terakhir_dijalankan` date DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`modul`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_pengaturan_skip_otomatis` (`modul`, `aktif`, `jumlah`) VALUES
('surat_keluar', 1, 3),
('surat_keluar_sp', 1, 3);

-- --------------------------------------------------------
-- Tabel: tbl_pengaturan_log (Toggle Aktif/Nonaktif Log Aktivitas)
-- Tabel BARU, baris tunggal (id selalu 1), mirip pola tbl_pengaturan_cetak.
-- Default AKTIF (1) â€” sesuai perilaku sejak fitur Log Aktivitas dibuat
-- (v1.25.0). Admin bisa menonaktifkan lewat menu Log Aktivitas bila tidak
-- diperlukan/ingin menghemat penulisan database.
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_pengaturan_log`;
CREATE TABLE `tbl_pengaturan_log` (
  `id` tinyint(1) NOT NULL DEFAULT 1,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_pengaturan_log` (`id`, `enabled`) VALUES (1, 1);

-- --------------------------------------------------------
-- Tabel: tbl_pengaturan_nomor (Tahun aktif penomoran agenda)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tbl_pengaturan_nomor`;
CREATE TABLE `tbl_pengaturan_nomor` (
  `id` tinyint(1) NOT NULL DEFAULT 1,
  `tahun_aktif` char(4) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_pengaturan_nomor` (`id`, `tahun_aktif`) VALUES (1, YEAR(CURRENT_DATE()));

COMMIT;


-- =============================================================
-- Migrasi v1.24.0 — Pengaturan Role per Modul + Role Kepala Instansi
-- =============================================================
-- Jalankan file ini SAJA jika instalasi Anda sudah berjalan dan
-- sudah memiliki data produksi.
--
-- TIDAK mengubah struktur tbl_user sama sekali (tabel itu dipakai bersama
-- aplikasi lain) — role "Kepala Instansi" memakai nilai 2 pada kolom
-- `admin` yang sudah ada (1=admin, 2=kepala_instansi, selain itu=staf).
--
-- CATATAN: migrasi ini HANYA perlu dijalankan SEKALI.
-- =============================================================

CREATE TABLE IF NOT EXISTS `tbl_role_modul` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role` varchar(30) NOT NULL,
  `modul` varchar(50) NOT NULL,
  `boleh_akses` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_modul` (`role`, `modul`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `tbl_role_modul` (`role`, `modul`, `boleh_akses`) VALUES
('staf', 'surat_masuk', 1),
('staf', 'surat_keluar', 1),
('staf', 'surat_keluar_sp', 1),
('staf', 'disposisi', 1),
('staf', 'scan', 1),
('staf', 'laporan', 1),
('staf', 'klasifikasi', 1),
('kepala_instansi', 'surat_masuk', 1),
('kepala_instansi', 'surat_keluar', 1),
('kepala_instansi', 'surat_keluar_sp', 1),
('kepala_instansi', 'disposisi', 1),
('kepala_instansi', 'scan', 0),
('kepala_instansi', 'laporan', 1),
('kepala_instansi', 'klasifikasi', 0);


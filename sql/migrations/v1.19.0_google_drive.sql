-- =============================================================
-- Migrasi v1.19.0 — Integrasi Google Drive (Cadangan Lampiran)
-- =============================================================
-- Jalankan file ini SAJA jika instalasi Anda sudah berjalan dan
-- sudah memiliki data produksi (tidak perlu re-import sql/database.sql
-- yang lengkap).
--
-- CATATAN: migrasi ini HANYA perlu dijalankan SEKALI. Bila Anda tidak
-- sengaja menjalankannya dua kali dan muncul error "Duplicate column
-- name" — itu tandanya migrasi ini SUDAH berhasil diterapkan sebelumnya,
-- aman untuk diabaikan.
-- =============================================================

-- Kolom Google Drive untuk lampiran (file tetap ada di server, kolom
-- ini hanya mencatat salinan cadangan Drive bila fitur diaktifkan).
ALTER TABLE `tbl_surat_masuk`
  ADD COLUMN `gdrive_file_id` varchar(100) DEFAULT NULL,
  ADD COLUMN `gdrive_link` varchar(500) DEFAULT NULL;

ALTER TABLE `tbl_surat_keluar`
  ADD COLUMN `gdrive_file_id` varchar(100) DEFAULT NULL,
  ADD COLUMN `gdrive_link` varchar(500) DEFAULT NULL;

ALTER TABLE `tbl_surat_keluar_sp`
  ADD COLUMN `gdrive_file_id` varchar(100) DEFAULT NULL,
  ADD COLUMN `gdrive_link` varchar(500) DEFAULT NULL;

-- Tabel pengaturan Google Drive (baris tunggal)
CREATE TABLE IF NOT EXISTS `tbl_pengaturan_gdrive` (
  `id` tinyint(1) NOT NULL DEFAULT 1,
  `enabled` tinyint(1) NOT NULL DEFAULT 0,
  `folder_id` varchar(100) DEFAULT NULL,
  `credential_file` varchar(255) DEFAULT NULL,
  `last_error` varchar(500) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_pengaturan_gdrive` (`id`, `enabled`, `folder_id`, `credential_file`)
SELECT 1, 0, NULL, NULL
WHERE NOT EXISTS (SELECT 1 FROM `tbl_pengaturan_gdrive` WHERE `id` = 1);


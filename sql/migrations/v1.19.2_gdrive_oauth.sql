-- =============================================================
-- Migrasi v1.19.2 — Dukungan OAuth Google Drive (Akun Pribadi)
-- =============================================================
-- Jalankan file ini SAJA jika instalasi Anda sudah berjalan dan
-- sudah menjalankan migrasi v1.19.0 sebelumnya.
--
-- LATAR BELAKANG: Service Account (v1.19.0) ternyata TIDAK BISA upload
-- ke folder Google Drive pribadi biasa (error "Service Accounts do not
-- have storage quota") — itu hanya bekerja bila folder ada di Shared
-- Drive Google Workspace (berbayar). Migrasi ini menambah dukungan
-- metode OAuth (akun Gmail biasa) yang bekerja untuk siapa saja.
--
-- CATATAN: migrasi ini HANYA perlu dijalankan SEKALI.
-- =============================================================

ALTER TABLE `tbl_pengaturan_gdrive`
  ADD COLUMN `auth_method` enum('oauth','service_account') NOT NULL DEFAULT 'oauth' AFTER `enabled`,
  ADD COLUMN `client_id` varchar(255) DEFAULT NULL AFTER `credential_file`,
  ADD COLUMN `oauth_file` varchar(255) DEFAULT NULL AFTER `client_id`,
  ADD COLUMN `connected_email` varchar(255) DEFAULT NULL AFTER `oauth_file`;

-- Bila sebelumnya sudah pernah mengisi credential_file (Service Account),
-- set auth_method-nya supaya tetap konsisten dengan pengaturan lama.
UPDATE `tbl_pengaturan_gdrive` SET `auth_method` = 'service_account' WHERE `credential_file` IS NOT NULL;


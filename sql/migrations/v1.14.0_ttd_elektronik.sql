-- =============================================================
-- Migrasi v1.14.0 — Disposisi Elektronik (Tanda Tangan Digital)
-- =============================================================
-- Jalankan file ini SAJA jika instalasi Anda sudah berjalan dan
-- sudah memiliki data produksi (tidak perlu re-import sql/database.sql
-- yang lengkap).
--
-- PENTING: migrasi ini TIDAK mengubah struktur tbl_user sama sekali
-- (tabel tersebut dipakai bersama aplikasi lain). Tanda tangan
-- disimpan di tabel baru tbl_ttd yang berdiri sendiri.
--
-- CATATAN: migrasi ini HANYA perlu dijalankan SEKALI. Bila Anda tidak
-- sengaja menjalankannya dua kali dan muncul error "Duplicate column
-- name" — itu tandanya migrasi ini SUDAH berhasil diterapkan sebelumnya,
-- aman untuk diabaikan.
-- =============================================================

-- Kolom tambahan di tbl_disposisi untuk mencatat siapa & kapan
-- disposisi ditandatangani secara elektronik.
ALTER TABLE `tbl_disposisi`
  ADD COLUMN `signed_by` tinyint(2) DEFAULT NULL COMMENT 'id_user penandatangan elektronik',
  ADD COLUMN `signed_at` timestamp NULL DEFAULT NULL COMMENT 'waktu tanda tangan elektronik';

-- Tabel baru untuk menyimpan file gambar tanda tangan tiap user
CREATE TABLE IF NOT EXISTS `tbl_ttd` (
  `id_user` tinyint(2) NOT NULL,
  `file_ttd` varchar(250) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Akun Kepala Bagian (contoh) — hanya dibuat jika username 'kabag'
-- belum ada, agar migrasi aman dijalankan berkali-kali.
-- SEGERA edit username, password, nama, dan NIP lewat menu
-- Manajemen User agar sesuai data pejabat sungguhan.
-- Password default: kabag123
INSERT INTO `tbl_user` (`username`, `password`, `nama`, `nip`, `admin`)
SELECT 'kabag', MD5('kabag123'), 'Kepala Bagian Perekonomian', '', 1
WHERE NOT EXISTS (SELECT 1 FROM `tbl_user` WHERE `username` = 'kabag');


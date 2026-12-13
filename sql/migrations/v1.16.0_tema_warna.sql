-- =============================================================
-- Migrasi v1.16.0 — Pengaturan Tema Warna
-- =============================================================
-- Jalankan file ini SAJA jika instalasi Anda sudah berjalan dan
-- sudah memiliki data produksi (tidak perlu re-import sql/database.sql
-- yang lengkap).
--
-- Tabel baru ini berdiri sendiri, TIDAK mengubah struktur tbl_user
-- sama sekali.
-- =============================================================

CREATE TABLE IF NOT EXISTS `tbl_user_settings` (
  `id_user` tinyint(2) NOT NULL,
  `theme_color` varchar(20) NOT NULL DEFAULT 'indigo',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =============================================================
-- Migrasi v1.18.0 — Pengaturan Margin Cetak Disposisi
-- =============================================================
-- Jalankan file ini SAJA jika instalasi Anda sudah berjalan dan
-- sudah memiliki data produksi (tidak perlu re-import sql/database.sql
-- yang lengkap).
-- =============================================================

CREATE TABLE IF NOT EXISTS `tbl_pengaturan_cetak` (
  `id` tinyint(1) NOT NULL DEFAULT 1,
  `margin_atas` decimal(3,2) NOT NULL DEFAULT 0.70,
  `margin_bawah` decimal(3,2) NOT NULL DEFAULT 0.70,
  `margin_kiri` decimal(3,2) NOT NULL DEFAULT 0.70,
  `margin_kanan` decimal(3,2) NOT NULL DEFAULT 0.70,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_pengaturan_cetak` (`id`, `margin_atas`, `margin_bawah`, `margin_kiri`, `margin_kanan`)
SELECT 1, 0.70, 0.70, 0.70, 0.70
WHERE NOT EXISTS (SELECT 1 FROM `tbl_pengaturan_cetak` WHERE `id` = 1);


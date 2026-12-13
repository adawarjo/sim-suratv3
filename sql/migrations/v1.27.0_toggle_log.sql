-- =============================================================
-- Migrasi v1.27.0 — Toggle Aktif/Nonaktif Log Aktivitas
-- =============================================================
-- Jalankan file ini SAJA jika instalasi Anda sudah berjalan dan
-- sudah menjalankan migrasi v1.25.0_log_aktivitas.sql sebelumnya.
--
-- CATATAN: migrasi ini HANYA perlu dijalankan SEKALI.
-- =============================================================

CREATE TABLE IF NOT EXISTS `tbl_pengaturan_log` (
  `id` tinyint(1) NOT NULL DEFAULT 1,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_pengaturan_log` (`id`, `enabled`)
SELECT 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `tbl_pengaturan_log` WHERE `id` = 1);


-- =============================================================
-- Migrasi v1.25.0 — Log Aktivitas User
-- =============================================================
-- Jalankan file ini SAJA jika instalasi Anda sudah berjalan dan
-- sudah memiliki data produksi.
--
-- CATATAN: migrasi ini HANYA perlu dijalankan SEKALI.
-- =============================================================

CREATE TABLE IF NOT EXISTS `tbl_log_aktivitas` (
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


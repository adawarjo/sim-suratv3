-- Pengaturan tahun aktif untuk penomoran agenda.
-- Nomor tetap dihitung per tahun dan data tahun sebelumnya tidak diubah.
CREATE TABLE IF NOT EXISTS `tbl_pengaturan_nomor` (
  `id` tinyint(1) NOT NULL DEFAULT 1,
  `tahun_aktif` char(4) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `tbl_pengaturan_nomor` (`id`, `tahun_aktif`) VALUES (1, YEAR(CURRENT_DATE()));

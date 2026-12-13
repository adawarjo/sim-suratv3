-- Menyimpan data hari libur nasional yang diperbarui dari API SKB 3 Menteri.
CREATE TABLE IF NOT EXISTS `tbl_hari_libur_nasional` (
  `tanggal` date NOT NULL,
  `tahun` smallint(5) unsigned NOT NULL,
  `nama` varchar(255) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`tanggal`),
  KEY `idx_tahun` (`tahun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


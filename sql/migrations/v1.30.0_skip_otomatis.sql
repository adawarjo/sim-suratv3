-- Pengaturan skip agenda otomatis harian untuk Surat Keluar dan SPPD.
-- Aman dijalankan berulang; tidak mengubah nomor/data surat yang sudah ada.
CREATE TABLE IF NOT EXISTS `tbl_pengaturan_skip_otomatis` (
  `modul` varchar(30) NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `jumlah` smallint(5) unsigned NOT NULL DEFAULT 3,
  `terakhir_dijalankan` date DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`modul`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `tbl_pengaturan_skip_otomatis` (`modul`, `aktif`, `jumlah`) VALUES
('surat_keluar', 1, 3),
('surat_keluar_sp', 1, 3);


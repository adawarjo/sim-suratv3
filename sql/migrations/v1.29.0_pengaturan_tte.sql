-- Pengaturan aktif/nonaktif TTE untuk disposisi.
-- Aman dijalankan ulang; tidak mengubah data tanda tangan yang sudah ada.
CREATE TABLE IF NOT EXISTS `tbl_pengaturan_tte` (
  `id` tinyint(1) NOT NULL DEFAULT 1,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `tbl_pengaturan_tte` (`id`, `aktif`) VALUES (1, 1);


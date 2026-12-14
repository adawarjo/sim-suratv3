-- Menyimpan satu agenda opsional untuk setiap surat masuk.
CREATE TABLE IF NOT EXISTS `tbl_agenda_surat_masuk` (
  `id_agenda` int(10) NOT NULL AUTO_INCREMENT,
  `id_surat` int(10) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` varchar(500) NOT NULL DEFAULT '',
  PRIMARY KEY (`id_agenda`),
  UNIQUE KEY `uq_agenda_surat_masuk` (`id_surat`),
  KEY `idx_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

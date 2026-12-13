-- =============================================================
-- Migrasi v1.7.0 — Tambah tabel Surat Keluar SPPD
-- =============================================================
-- Jalankan file ini SAJA jika instalasi Anda sudah berjalan dan
-- sudah memiliki data produksi (tidak perlu re-import sql/database.sql
-- yang lengkap, cukup tabel baru ini).
-- =============================================================

CREATE TABLE IF NOT EXISTS `tbl_surat_keluar_sp` (
  `id_surat` int(10) NOT NULL AUTO_INCREMENT,
  `no_agenda` int(10) NOT NULL,
  `tahun` varchar(4) NOT NULL DEFAULT '',
  `tujuan` varchar(250) NOT NULL,
  `no_surat` varchar(50) NOT NULL,
  `isi` mediumtext NOT NULL,
  `kode` text NOT NULL,
  `tgl_surat` date NOT NULL,
  `tgl_catat` date NOT NULL,
  `file` varchar(250) NOT NULL,
  `keterangan` varchar(250) NOT NULL,
  `id_user` tinyint(2) NOT NULL,
  PRIMARY KEY (`id_surat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


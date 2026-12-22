-- Jalankan setelah migrasi dasar SPPD.
CREATE TABLE IF NOT EXISTS `tbl_surat_keluar_sp_new` LIKE `tbl_surat_keluar_sp`;
ALTER TABLE `tbl_surat_keluar_sp_new`
  ADD COLUMN `sub_kegiatan` varchar(20) NOT NULL DEFAULT '' AFTER `kode`;

-- Menyimpan Perihal / Isi Ringkas pada agenda surat masuk.
ALTER TABLE `tbl_agenda_surat_masuk`
  ADD COLUMN `perihal` text NOT NULL AFTER `keterangan`;

-- Isi agenda yang sudah ada dilengkapi dari surat masuk terkait.
UPDATE `tbl_agenda_surat_masuk` AS a
INNER JOIN `tbl_surat_masuk` AS s ON s.`id_surat` = a.`id_surat`
SET a.`perihal` = s.`isi`;

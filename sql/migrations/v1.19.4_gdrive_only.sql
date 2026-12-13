-- =============================================================
-- Migrasi v1.19.4 — Opsi "Hanya Simpan di Google Drive"
-- =============================================================
-- Jalankan file ini SAJA jika instalasi Anda sudah berjalan dan
-- sudah menjalankan migrasi v1.19.0/v1.19.2 sebelumnya.
--
-- Menambahkan opsi untuk menghapus otomatis file lokal setelah berhasil
-- ter-upload ke Google Drive (hemat ruang penyimpanan hosting). Sebagai
-- jaring pengaman, bila upload ke Drive GAGAL, file lokal tetap disimpan
-- (tidak pernah menghapus satu-satunya salinan yang ada).
--
-- CATATAN: migrasi ini HANYA perlu dijalankan SEKALI.
-- =============================================================

ALTER TABLE `tbl_pengaturan_gdrive`
  ADD COLUMN `only_gdrive` tinyint(1) NOT NULL DEFAULT 0 AFTER `enabled`;


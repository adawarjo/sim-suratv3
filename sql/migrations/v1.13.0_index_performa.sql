-- =============================================================
-- Migrasi v1.13.0 — Tambah Indeks Performa
-- =============================================================
-- Jalankan file ini SAJA jika instalasi Anda sudah berjalan dan
-- sudah memiliki data produksi (tidak perlu re-import sql/database.sql
-- yang lengkap, cukup tambahan indeks ini). Tidak mengubah data sama
-- sekali, hanya mempercepat pencarian & pengurutan.
--
-- CATATAN: migrasi ini HANYA perlu dijalankan SEKALI. Bila Anda tidak
-- sengaja menjalankannya dua kali dan muncul error "Duplicate key name"
-- — itu tandanya migrasi ini SUDAH berhasil diterapkan sebelumnya, aman
-- untuk diabaikan.
-- =============================================================

-- Login (WHERE username = ?) — paling sering dieksekusi di seluruh aplikasi
ALTER TABLE `tbl_user`
  ADD INDEX `idx_username` (`username`);

-- Daftar Surat Masuk: ORDER BY tahun DESC, no_agenda DESC + filter tahun
ALTER TABLE `tbl_surat_masuk`
  ADD INDEX `idx_tahun_agenda` (`tahun`, `no_agenda`);

-- Daftar Surat Keluar: ORDER BY tahun DESC, no_agenda DESC + filter tahun
ALTER TABLE `tbl_surat_keluar`
  ADD INDEX `idx_tahun_agenda` (`tahun`, `no_agenda`);

-- Daftar Surat Keluar SPPD: ORDER BY tahun DESC, no_agenda DESC + filter tahun
ALTER TABLE `tbl_surat_keluar_sp`
  ADD INDEX `idx_tahun_agenda` (`tahun`, `no_agenda`);

-- Dashboard & filter status disposisi (WHERE status='Proses' AND batas_waktu < CURDATE())
ALTER TABLE `tbl_disposisi`
  ADD INDEX `idx_status_batas` (`status`, `batas_waktu`);

-- Autocomplete & urutan klasifikasi (ORDER BY kode, pencarian kode)
ALTER TABLE `tbl_klasifikasi`
  ADD INDEX `idx_kode` (`kode`(50));


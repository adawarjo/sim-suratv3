-- Tambahkan modul TTE pribadi dan Riwayat Versi ke pengaturan role.
-- Default akses tetap terbuka untuk menjaga perilaku sebelum modul ini diatur.
INSERT IGNORE INTO `tbl_role_modul` (`role`, `modul`, `boleh_akses`) VALUES
('staf', 'tte_pribadi', 1),
('staf', 'riwayat_versi', 1),
('kepala_instansi', 'tte_pribadi', 1),
('kepala_instansi', 'riwayat_versi', 1);


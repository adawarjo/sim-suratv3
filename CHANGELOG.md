# Changelog

Semua perubahan penting pada aplikasi SIM-Surat dicatat di file ini.
Format mengikuti [Keep a Changelog](https://keepachangelog.com/) dan
[Semantic Versioning](https://semver.org/) (MAJOR.MINOR.PATCH).

---

## [1.53.0] - SPPD Baru dan Kalendar
### Added
- SPPD (New) mendukung nomor agenda terpisah untuk setiap sub kegiatan, filter daftar, skip per sub kegiatan atau semua sub kegiatan, dan tampilan riwayat skip berkelompok dengan paginasi.
- Kalendar Persuratan dan Pengaturan Nomor Agenda mencakup SPPD (New).
### Fixed
- Warna label sub kegiatan memakai kelas yang tersedia pada CSS statis.

## [1.44.0] - Pengaturan Tahun Penomoran Agenda
### Added
- Menu admin Pengaturan Nomor Agenda untuk memilih tahun aktif dan melihat nomor berikutnya pada tiap modul.
- Formulir, daftar surat, dan skip otomatis memakai tahun agenda aktif; nomor dihitung terpisah per tahun sehingga tahun baru yang belum memiliki agenda mulai dari nomor 1.
- Migrasi `sql/migrations/v1.44.0_pengaturan_nomor_agenda.sql` menambahkan penyimpanan tahun penomoran aktif.

## [1.43.0] - Perihal pada Kalendar Agenda
### Added
- Perihal / Isi Ringkas surat masuk disimpan bersama agenda dan terlihat sebagai tooltip saat kursor diarahkan ke agenda pada kalender.
- Migrasi sql/migrations/v1.43.0_perihal_agenda.sql menambahkan kolom Perihal dan mengisi agenda tersimpan dari data surat terkait.

## [1.42.0] - Agenda Surat Masuk di Kalendar Agenda
### Added
- Form Surat Masuk memiliki tanggal dan keterangan agenda opsional di atas klasifikasi kode.
- Agenda tersimpan bersama surat masuk, dapat diperbarui atau dihapus saat surat diedit, dan tampil pada tanggalnya di Kalendar Agenda.
- Migrasi sql/migrations/v1.42.0_agenda_surat_masuk.sql menambahkan tabel agenda surat masuk.

## [1.41.0] - Hari Libur Nasional di Kalendar
### Added
- Tombol pembaruan hari libur nasional untuk tahun yang sedang dipilih, dengan data bersumber dari API yang mengacu pada SKB 3 Menteri.
- Tanggal hari libur nasional ditandai merah dan nama hari libur ditampilkan di kalender; hari Minggu juga berwarna merah.
- Migrasi sql/migrations/v1.41.0_hari_libur_nasional.sql menambahkan tabel penyimpanan data hari libur.

## [1.40.0] - Jumlah Skip di Kalendar
### Changed
- Kalendar persuratan kini menampilkan jumlah surat dan nomor skip secara terpisah per hari serta dalam ringkasan bulanan.

## [1.39.2] - Perbaikan URL Aset Kalendar
### Fixed
- Menambahkan folder Kalendar ke deteksi BASE_URL agar stylesheet, skrip, dan tautan pada halaman kalender mengarah ke lokasi aplikasi yang benar.

## [1.39.1] - Perbaikan Tampilan Kalendar
### Fixed
- Menambahkan CSS lokal untuk kisi tujuh hari, ukuran sel kalender, dan tata letak filter agar tetap tampil pada build Tailwind statis.

## [1.39.0] - Kalendar Persuratan
### Added
- Menu Kalendar Persuratan menampilkan persebaran jumlah Surat Masuk, Surat Keluar, atau Surat Keluar SPPD per tanggal dalam tampilan kalender bulanan dengan hari.
- Bulan dan jenis surat dapat dipilih; data penanda nomor yang dilewati tidak ikut dihitung.

## [1.38.0] - Normalisasi Riwayat Skip Surat Masuk
### Fixed
- Riwayat skip kini memecah catatan rentang lama menjadi satu baris per nomor, termasuk skip manual pada Surat Masuk.
- Data surat yang sudah ada pada suatu nomor tidak ditimpa saat normalisasi riwayat.

## [1.37.0] - Pagination Riwayat Versi
### Changed
- Riwayat versi kini menampilkan maksimal 5 entri changelog per halaman, lengkap dengan navigasi halaman dan informasi rentang entri yang ditampilkan.

## [1.36.0] - Keterangan Dua Baris
### Changed
- Field Keterangan pada form Tambah Surat Masuk, Surat Keluar, dan Surat Keluar SPPD kini berupa textarea dua baris.
- Field Keterangan pada modal Lewati Nomor di ketiga modul tersebut juga berupa textarea dua baris.

## [1.35.0] - Riwayat Skip Manual Per Nomor
### Changed
- Skip manual pada Surat Masuk, Surat Keluar, dan Surat Keluar SPPD kini membuat satu baris penanda untuk setiap nomor yang dilewati.
- Riwayat skip menampilkan setiap nomor secara terpisah, masing-masing tetap dapat diisi menjadi surat atau dihapus.

## [1.34.0] - Riwayat Skip Otomatis Per Nomor
### Changed
- Skip otomatis kini menyimpan satu penanda untuk setiap nomor agenda, sehingga tiga nomor tampil sebagai tiga baris agenda terpisah di riwayat.
- Cron memecah penanda rentang otomatis dari proses sebelumnya menjadi baris per nomor dengan aman dan idempoten.

## [1.33.0] - Konfirmasi Nomor Surat Masuk Duplikat
### Added
- Form Tambah Surat Masuk memeriksa nomor surat yang sama sebelum menyimpan dan meminta konfirmasi untuk melanjutkan atau membatalkan.
- Pemeriksaan dilakukan kembali di server sebelum lampiran dan data disimpan.

## [1.32.0] - CAPTCHA Halaman Login
### Added
- Verifikasi hitung sederhana pada halaman login, dengan jawaban disimpan dan diperiksa di server.
- Tantangan CAPTCHA diperbarui setiap kali percobaan login gagal.

## [1.31.0] - Modul Tambahan pada Pengaturan Role
### Added
- Modul **Tanda Tangan Elektronik** dan **Riwayat Versi** kini dapat diatur untuk role Staf dan Kepala Instansi.
- Akses langsung melalui URL serta tautan menu mengikuti pengaturan role masing-masing.
- Migrasi `sql/migrations/v1.31.0_role_modul_tambahan.sql` menambahkan pengaturan default aktif untuk instalasi yang sudah berjalan.

## [1.30.0] - Penyempurnaan Pengelolaan Surat
### Added
- Menu Admin **Pengaturan Skip Otomatis** untuk mengaktifkan skip harian dan mengatur jumlah nomor secara terpisah bagi Surat Keluar dan Surat Keluar SPPD (default 3 nomor per modul per hari).
- Skrip CLI `cron/skip_otomatis.php` yang idempoten per tanggal dan memakai transaksi saat menyimpan penanda skip serta tanggal proses.
- Migrasi `sql/migrations/v1.30.0_skip_otomatis.sql` untuk instalasi yang sudah berjalan.

### Changed
- Pencarian Surat Masuk, Surat Keluar, dan SPPD menyediakan field terpisah untuk nomor agenda, nomor surat, asal/tujuan, perihal, dan tanggal; filter tahun default ke tahun aktif.
- Template Undangan dan Disposisi pada formulir Surat Masuk mencantumkan baris Perihal. Tinggi field Perihal/Isi Ringkas menyesuaikan isi.
- Jika Admin menandatangani disposisi secara elektronik, cetakan menampilkan nama dan NIP pejabat dari Profil Instansi bersama gambar tanda tangan dan waktu TTE.
- Menu sidebar Master Data dan Pengaturan kini dapat dilipat; submenu terbuka otomatis saat halaman terkait aktif.

### Fixed
- Riwayat skip otomatis menampilkan pelaku sebagai **Sistem** tanpa mencampur kolasi nama database, mencegah error SQL pada database dengan kolasi berbeda.

## [1.29.0] - Pengaturan TTE Disposisi
### Added
- Menu Admin **Pengaturan TTE Disposisi** untuk mengaktifkan atau menonaktifkan tanda tangan elektronik pada disposisi.
- Saat TTE dinonaktifkan, tombol penandatanganan disembunyikan dan endpoint menolak tanda tangan baru; tanda tangan yang sudah tercatat tetap tampil.
- Migrasi `sql/migrations/v1.29.0_pengaturan_tte.sql` menambahkan tabel pengaturan tanpa mengubah data disposisi maupun tanda tangan.

## [1.28.1] - Upload Lampiran Langsung dari Kamera HP
### Fixed
- **Upload lampiran surat sudah lama mendukung gambar (JPG/PNG)** di sisi
  server, tapi form-nya tidak punya atribut `accept` sama sekali â€”
  akibatnya di HP, dialog pemilih file tidak menampilkan opsi **"Ambil
  Foto"/Kamera** dengan jelas, terasa seperti cuma bisa unggah dari
  penyimpanan/file manager.
- Ditambahkan `accept="image/*,.pdf,.doc,.docx,.xls,.xlsx"` pada input
  lampiran di ketiga modul (Surat Masuk, Surat Keluar, Surat Keluar SPPD â€”
  form Tambah & Edit, 6 file total). Sekarang saat diketuk di HP, dialog
  otomatis menawarkan pilihan **Kamera/Ambil Foto**, **Galeri**, atau
  **Berkas** â€” sambil tetap bisa memilih PDF/Word/Excel seperti biasa.
- Label field lampiran diseragamkan jadi **"Lampiran File (PDF/Gambar/Office)"**
  di semua form (sebagian sebelumnya cuma bertuliskan "Lampiran File" tanpa
  keterangan format).
### Notes
- Tidak ada perubahan validasi/backend â€” jenis file yang diterima
  (`pdf, jpg, jpeg, png, doc, docx, xls, xlsx`) sudah sama seperti
  sebelumnya, ini murni perbaikan pengalaman pengguna di sisi form.
- Diuji end-to-end: upload foto JPG sungguhan lewat form â†’ tersimpan benar
  sebagai file JPEG valid, ikon gambar tampil benar di halaman detail;
  diverifikasi konsisten di ketiga modul (Tambah & Edit).

---

## [1.28.0] - Hapus Surat: Lampiran di Google Drive Ikut Terhapus
### Changed
- Saat surat (Surat Masuk, Surat Keluar, atau Surat Keluar SPPD) **dihapus**,
  lampirannya di **Google Drive ikut terhapus otomatis** â€” sebelumnya hanya
  file di server (hosting) yang terhapus, file di Drive tertinggal
  (menumpuk sebagai file "yatim" yang tidak lagi terhubung ke data apa pun).
- Berlaku juga saat **lampiran diganti** lewat halaman Edit: file lama di
  Google Drive ikut dihapus begitu file baru berhasil diunggah â€” mencegah
  penumpukan file lama yang tidak terpakai di Drive.
- Fungsi baru `cobaHapusDariGdrive()` di `includes/functions.php`, dipanggil
  dari `hapus.php` dan `edit.php` ketiga modul.
### Notes
- Bersifat **best-effort**: bila hapus di Drive gagal (mis. token
  kedaluwarsa, file sudah terhapus manual sebelumnya), proses hapus/edit
  surat di server **tetap berhasil normal** â€” tidak ada satu pun operasi
  yang gagal gara-gara Drive bermasalah.
- Tidak berpengaruh sama sekali bila integrasi Google Drive sedang
  nonaktif atau surat tidak memiliki `gdrive_file_id` (mis. dibuat sebelum
  integrasi Drive diaktifkan) â€” langsung dilewati tanpa error.
- Diuji end-to-end lengkap (simulasi upload & hapus Drive): (1) hapus surat
  dengan lampiran ter-upload ke Drive â†’ file lokal DAN file Drive
  (dengan ID yang cocok persis) sama-sama terhapus; (2) ganti lampiran
  lewat Edit â†’ file lokal lama terhapus, file Drive lama terhapus (ID lama
  yang tepat), ID Drive baru tersimpan menggantikan yang lama; (3) hapus
  surat saat integrasi Drive nonaktif â†’ tetap berhasil normal tanpa error.

---

## [1.27.0] - Toggle Aktif/Nonaktif Log Aktivitas
### Added
- **Toggle baru** di halaman Log Aktivitas (khusus Admin) untuk
  mengaktifkan/menonaktifkan pencatatan log â€” berguna bila tidak diperlukan
  atau ingin menghemat penulisan database.
- Bila **dinonaktifkan**: akses modul baru tidak dicatat sama sekali sampai
  diaktifkan kembali. **Catatan lama tidak terhapus** â€” hanya pencatatan
  BARU yang berhenti.
- Perubahan tersimpan otomatis begitu toggle diklik (tidak perlu tombol
  simpan terpisah).
- Tabel baru `tbl_pengaturan_log` (baris tunggal), default **aktif**
  (mempertahankan perilaku sejak Log Aktivitas dibuat di v1.25.0).
- Fungsi baru `logAktivitasAktif()` di `includes/functions.php` â€” dicek
  otomatis oleh `catatLogAktivitas()` sebelum menulis ke database.
### Notes
- Bersifat **fail-open**: bila tabel pengaturan belum ada (instalasi lama
  belum migrasi), pencatatan tetap AKTIF seperti sebelumnya â€” tidak ada
  perubahan perilaku sampai admin sengaja menonaktifkannya lewat toggle ini.
- Diuji lengkap: nonaktifkan â†’ akses beberapa modul â†’ tidak ada catatan baru
  bertambah; aktifkan kembali â†’ pencatatan berjalan normal lagi; Staf tetap
  ditolak akses halaman ini.

---

## [1.26.0] - Menu Riwayat Versi Aplikasi
### Added
- **Menu baru "Riwayat Versi"** (`pengaturan/riwayat_versi.php`, bisa
  diakses **semua user**, bukan cuma Admin) â€” menampilkan isi
  `CHANGELOG.md` langsung di dalam aplikasi dengan tampilan rapi
  (kartu per versi, badge kategori berwarna: Ditambahkan/Diubah/
  Diperbaiki/Keamanan/Catatan), tanpa perlu membuka file secara manual.
- Menampilkan **versi aplikasi yang terpasang saat ini** dengan jelas di
  bagian atas halaman.
- Teks "SIM-Surat v{versi}" di footer sidebar kini **bisa diklik**,
  langsung menuju halaman Riwayat Versi.
- Fungsi baru `renderChangelogHtml()` di `includes/functions.php` â€” parser
  Markdown ringan yang dibuat khusus mengikuti format `CHANGELOG.md`
  aplikasi ini (bukan parser Markdown umum), sehingga tidak perlu
  menambah dependensi/library eksternal apa pun.
### Notes
- Diuji dengan **seluruh isi CHANGELOG.md** (dari v1.0.0 sampai v1.25.0,
  puluhan entri) â€” parser berhasil merender semuanya tanpa error, termasuk
  teks dengan karakter khusus (`<`, `>`, kutip) yang ter-escape dengan
  aman, serta konten yang secara kebetulan menyebut kata "fatal error"
  dalam konteks historis (bukan error sungguhan).
- Diverifikasi lewat screenshot: tampilan rapi, badge kategori berwarna
  sesuai jenisnya, kode inline dan teks tebal terformat benar.
- Staf & Kepala Instansi bisa mengakses halaman ini seperti Admin (bersifat
  informasional, tidak ada operasi tulis/hapus data apa pun di halaman ini).

---

## [1.25.0] - Log Aktivitas User (IP & Modul Diakses)
### Added
- **Menu baru "Log Aktivitas"** (`pengaturan/log_aktivitas.php`, khusus
  Admin) â€” mencatat setiap kali user mengakses sebuah modul: siapa (nama +
  username), dari **alamat IP** mana, **modul** apa yang diakses, URL
  lengkapnya, dan kapan.
- Pencatatan berjalan **otomatis** lewat `requireModuleAccess()` â€” tidak
  perlu ubah apa pun di masing-masing file modul, semua modul yang sudah
  dilindungi otomatis tercatat (Surat Masuk, Surat Keluar, Surat Keluar
  SPPD, Disposisi, Scan QR Disposisi, Laporan, Klasifikasi Surat).
- Halaman log dilengkapi **filter** (cari username/nama/IP, filter per
  modul) dan **paginasi**.
- **Admin bisa menghapus**: satu catatan log, seluruh log lebih lama dari
  30 hari (housekeeping cepat), atau **hapus semua log sekaligus**.
- Username disimpan ke session saat login (`$_SESSION['username']`) â€”
  sebelumnya belum tersimpan, dibutuhkan untuk pencatatan log ini.
- Tabel baru `tbl_log_aktivitas`, sepenuhnya terpisah dari tabel lain.
### Notes
- Pencatatan bersifat **best-effort** (dibungkus try/catch) â€” kegagalan
  mencatat log (mis. tabel belum di-migrasi) tidak akan mengganggu
  penggunaan aplikasi sama sekali.
- Alamat IP diambil dari `REMOTE_ADDR` (nilai yang bisa dipercaya), **bukan**
  header seperti `X-Forwarded-For` yang bisa dipalsukan bebas oleh klien
  tanpa reverse proxy tepercaya di depannya.
- Diuji lengkap: akses beberapa modul oleh 2 user berbeda â†’ semua tercatat
  benar (nama, IP, modul, URL); filter modul & username berfungsi; hapus
  satu/lama/semua berfungsi; Staf ditolak akses halaman ini (khusus Admin).

---

## [1.24.2] - Keterangan QR Code Diganti Jadi Kode Tahun-Agenda
### Changed
- Teks keterangan di bawah QR Code pada cetak disposisi & blangko kosong
  diganti dari "Scan untuk input disposisi" menjadi **kode aslinya**
  (format `tahun-noagenda`, mis. `2026-94`) â€” rata tengah terhadap QR Code.
  Memudahkan input manual di menu Scan QR Disposisi bila QR sulit dipindai
  (kode langsung terlihat, tidak perlu menghitung dari No. Agenda & tahun
  surat secara terpisah).
### Notes
- Diuji lengkap: kode tampil benar di kedua halaman cetak, rata tengah
  terhadap gambar QR Code (diverifikasi lewat render visual).

---

## [1.24.1] - Kepala Instansi Bisa Tanda Tangan Elektronik Disposisi
### Changed
- Selain **Admin** (mis. Kepala Bagian), role **Kepala Instansi** (baru di
  v1.24.0) sekarang juga bisa **menandatangani** dan **membatalkan tanda
  tangan** disposisi secara elektronik â€” masuk akal karena Kepala Instansi
  adalah pejabat berwenang, bukan sekadar staf operasional.
- Tombol "Tanda Tangani Elektronik" dan "Batalkan TTD" di halaman cetak
  disposisi kini juga tampil untuk role Kepala Instansi.
- **Staf tetap tidak diizinkan** menandatangani â€” hanya Admin dan Kepala
  Instansi (pejabat berwenang) yang bisa.
- Ditambahkan fungsi helper `bisaTandaTanganDisposisi()` di
  `includes/auth.php` untuk pengecekan terpusat, menggantikan pengecekan
  `isAdminLevel()` yang sebelumnya dipakai khusus untuk fitur ini di 4
  lokasi (`disposisi/cetak.php` Ã—2, `disposisi/tandatangani.php`,
  `disposisi/batal_tandatangan.php`).
### Notes
- Upload tanda tangan sendiri (menu profil) sudah terbuka untuk semua user
  sejak awal â€” tidak ada perubahan di bagian itu, Kepala Instansi tinggal
  unggah tanda tangannya seperti user lain.
- Diuji lengkap: Kepala Instansi berhasil upload TTD & menandatangani
  disposisi (nama penandatangan & tombol Batalkan TTD tampil benar); Staf
  tetap ditolak (tombol tidak tampil, percobaan langsung ke endpoint juga
  ditolak); Admin tetap berfungsi normal seperti sebelumnya (diverifikasi
  ulang, sempat terlihat seperti gagal tapi ternyata cuma karena akun uji
  belum unggah tanda tangan â€” bukan regresi).

---

## [1.24.0] - Modul Baru: Pengaturan Role + Role Kepala Instansi
### Added
- **Menu baru "Pengaturan Role"** (`pengaturan/role.php`, khusus Admin) â€”
  matriks role Ã— modul dengan checkbox untuk mengatur modul apa saja yang
  boleh diakses tiap role, dilengkapi kartu ringkasan jumlah akun per role.
- **Role baru: Kepala Instansi** â€” memakai nilai `admin=2` pada kolom yang
  sudah ada di `tbl_user` (TIDAK ada kolom baru ditambahkan ke tabel
  tersebut, karena dipakai bersama aplikasi lain). Default akses: bisa
  melihat Surat Masuk/Keluar/SPPD, Disposisi, dan Laporan â€” tanpa akses ke
  Scan QR Disposisi & Klasifikasi Surat (bisa diubah kapan saja lewat
  Pengaturan Role).
- Form **Tambah User** & **Edit User** diperbarui â€” dropdown Level sekarang
  punya 3 pilihan: Staf, Kepala Instansi, Admin (sebelumnya cuma Staf/Admin).
- **Daftar User** menampilkan badge role yang benar (Admin/Kepala
  Instansi/Staf) dengan warna berbeda untuk masing-masing.
- Modul yang bisa diatur aksesnya: Surat Masuk, Surat Keluar, Surat Keluar
  SPPD, Disposisi, Scan QR Disposisi, Laporan, Klasifikasi Surat. Modul
  sensitif (Backup, Manajemen User, Profil Instansi, semua halaman
  Pengaturan) **tetap terkunci khusus Admin**, tidak masuk daftar yang bisa
  diatur untuk role lain.
- Sidebar **otomatis menyesuaikan** â€” menu yang tidak diizinkan untuk role
  pengguna yang sedang login otomatis tersembunyi.
- Penguncian akses diterapkan ke **32 file** (7 halaman index + 25
  sub-halaman tambah/edit/hapus/cetak/dsb di semua modul terkait) â€” bukan
  cuma menyembunyikan menu, tapi benar-benar menolak akses langsung lewat
  URL bila role tidak diizinkan.
- Role **Admin selalu akses penuh** ke semua menu dan tidak pernah bisa
  dibatasi lewat Pengaturan Role â€” mencegah admin terkunci dari
  aplikasinya sendiri meski tidak sengaja mencabut semua akses.
### Changed
- **PENTING bagi instalasi yang sudah berjalan**: nilai `admin=2` pada
  `tbl_user` sebelumnya diperlakukan sama seperti Staf biasa; sejak versi
  ini, nilai tersebut punya arti baru sebagai **Kepala Instansi**. Akun
  manapun di database Anda yang saat ini bernilai `admin=2` akan otomatis
  terklasifikasi sebagai Kepala Instansi setelah update â€” silakan cek menu
  Manajemen User setelah update untuk memastikan tidak ada akun yang
  levelnya berubah tanpa sengaja.
### Notes
- Fondasi fitur ini (fungsi-fungsi di `includes/auth.php`) ternyata sudah
  mulai dibangun di sesi sebelumnya namun belum tersambung ke UI apa pun â€”
  versi ini melengkapi seluruh alurnya menjadi fitur yang benar-benar
  berfungsi end-to-end.
- Diuji lengkap: login sebagai Kepala Instansi â†’ akses modul yang diizinkan
  berhasil, yang dibatasi ditolak & redirect ke dashboard dengan pesan
  jelas; admin ubah pengaturan â†’ perubahan langsung berlaku (diuji dengan
  staf yang seketika terblokir/terizinkan); tambah & edit user dengan level
  Kepala Instansi lewat form (bukan manipulasi database langsung) berhasil
  kedua arah; admin tetap akses penuh meski seluruh pengaturan role
  di-nol-kan sekaligus.

---

## [1.23.1] - Perbaikan Deprecation Warning PHP 8 pada Library QR Code
### Fixed
- Library `phpqrcode` (ditambahkan di v1.22.0) memicu 2 jenis **deprecation
  warning** di PHP 8: (1) parameter opsional dideklarasikan sebelum parameter
  wajib pada 2 fungsi (`QRimage::png()`, `QRvect::svg()`), dan (2) pembuatan
  *dynamic property* `$cmyk` pada class `QRencode` (baru dilarang sejak PHP
  8.2). Keduanya tidak menyebabkan error fatal, tapi tetap membuat pesan
  warning muncul yang mengganggu.
- Diperbaiki dengan menambahkan nilai default yang hilang pada 2 fungsi
  tersebut (mengikuti pola yang sudah konsisten dipakai di bagian lain file
  yang sama), dan mendeklarasikan `$cmyk` sebagai properti class yang sah.
### Notes
- Diuji ulang menyeluruh dengan `error_reporting(E_ALL)` aktif penuh:
  generate QR di 4 level koreksi kesalahan (L/M/Q/H), teks panjang, serta
  lewat halaman cetak sungguhan â€” semua bersih tanpa warning/deprecation
  apa pun, baik di output HTML maupun log server PHP.
- QR code hasil generate diverifikasi ulang dengan pemindai sungguhan
  (`zbarimg`) setelah perbaikan â€” tetap terbaca benar, tidak ada regresi.

---

## [1.23.0] - Modul Baru: Scan QR Disposisi (Entri Cepat via Mobile)
### Added
- **Menu baru "Scan QR Disposisi"** â€” memakai kamera HP untuk memindai QR
  Code yang tercetak di lembar disposisi/blangko kosong (fitur QR Code sudah
  ada sejak v1.22.0), lalu **otomatis membuka form Tambah Disposisi** untuk
  surat yang bersangkutan â€” tidak perlu mencari manual di daftar surat.
- Tersedia juga **input kode manual** (format `tahun-noagenda`, mis.
  `2026-94`) sebagai alternatif bila kamera tidak tersedia/bermasalah, atau
  QR Code sulit dipindai (rusak/kotor/kurang cahaya).
- Bisa diakses oleh **semua user** (bukan cuma Admin) â€” sesuai kebutuhan
  pemakaian sehari-hari oleh staf yang menerima & mendisposisikan surat.
- Diimplementasikan memakai library `html5-qrcode` (di-vendor lokal ke
  `assets/vendor/`, lisensi Apache 2.0) â€” memakai kamera device langsung
  lewat browser, tanpa perlu aplikasi tambahan/native.
- Endpoint pemroses (`scan/proses.php`) memvalidasi format kode, mencari
  surat berdasarkan tahun+no agenda, dan mengembalikan pesan jelas bila
  surat tidak ditemukan atau format kode salah â€” dilindungi CSRF token.
### Notes
- **Penting â€” kamera butuh HTTPS**: browser modern memblokir akses kamera
  (`getUserMedia`) di halaman yang diakses lewat `http://` biasa (kecuali
  `localhost`). Bila aplikasi Anda belum pakai HTTPS, fitur scan kamera
  tidak akan berfungsi â€” gunakan input kode manual sebagai alternatif, atau
  aktifkan SSL/HTTPS di hosting (banyak penyedia hosting menyediakan SSL
  gratis via Let's Encrypt).
- Sebagian label tombol bawaan library (mis. "Request Camera Permissions")
  masih berbahasa Inggris â€” bagian internal library yang tidak mudah
  diterjemahkan tanpa mengubah file vendor aslinya. Tidak memengaruhi fungsi.
- Diuji lengkap: alur kode valid â†’ ditemukan â†’ redirect ke form Tambah
  Disposisi dengan data surat benar; kode tidak ditemukan â†’ pesan jelas;
  format kode salah â†’ ditolak; CSRF token salah â†’ ditolak; akses staf biasa
  (non-admin) â†’ berhasil.

---

## [1.22.0] - QR Code di Cetak Disposisi (Persiapan Entri via Mobile)
### Added
- **QR Code** ditambahkan di lembar cetak disposisi (`disposisi/cetak.php`)
  dan blangko kosong (`disposisi/cetak_kosong.php`), diposisikan di ujung
  kanan sejajar baris Batas Waktu/Kode.
- **Format isi QR**: `{tahun surat}-{no agenda}` (mis. `2026-94`) â€” dirancang
  agar nantinya bisa dipindai lewat HP untuk membuka entri disposisi terkait
  secara cepat tanpa perlu mencari manual (fitur pemindaian mobile menyusul
  di pembaruan berikutnya; untuk saat ini QR code-nya sudah tercetak dan siap
  dipakai).
- Diimplementasikan **murni PHP** memakai library `phpqrcode` yang di-vendor
  langsung (`vendor/phpqrcode/`, lisensi LGPL3) â€” TANPA Composer, TANPA
  panggilan API eksternal saat cetak (konsisten dengan pendekatan aplikasi
  ini yang menghindari dependensi berat/koneksi internet saat proses inti).
- Bersifat **best-effort**: bila gagal dibuat (mis. ekstensi PHP GD tidak
  aktif di server), halaman cetak tetap tampil normal tanpa QR code, tidak
  menggagalkan proses cetak.
### Fixed
- Ditemukan & diperbaiki regresi selama pengembangan: ukuran QR awal (20mm)
  sempat membuat **blangko kosong pada margin maksimal (1,0cm) meluber ke
  halaman kedua** â€” diperkecil ke 16mm, terbukti tetap terbaca sempurna oleh
  pemindai QR sungguhan sekaligus tidak lagi memicu masalah 2 halaman.
### Notes
- **Diverifikasi dengan pemindai QR sungguhan** (`zbarimg`, mendekode barcode
  seperti aplikasi kamera HP), bukan hanya diperiksa tampilannya â€” hasil
  pindai persis sesuai data surat (`2026-94`), termasuk pada simulasi
  resolusi rendah (72 DPI, meniru kondisi hasil scan kamera HP dari kertas
  fisik).
- Diuji regresi menyeluruh ulang (pelajaran dari insiden v1.18.2): seluruh 7
  data disposisi contoh + blangko kosong, pada margin 0,7cm (default) DAN
  1,0cm (batas maksimal) â€” semua terkonfirmasi tetap 1 halaman.

---

## [1.21.0] - Jenis Laporan Baru: Surat Masuk & Isi Disposisi
### Added
- Jenis laporan baru **"Surat Masuk & Isi Disposisi"** di menu Laporan â€”
  menampilkan surat masuk beserta isi disposisinya dalam satu laporan
  gabungan (kolom: No. Agenda, No. Surat, Asal Surat, Perihal surat, **Isi
  Disposisi** beserta pejabat yang dituju, Tanggal, Sifat, Status).
- Hanya menampilkan surat masuk yang **sudah punya disposisi** â€” satu surat
  yang didisposisikan ke lebih dari satu pejabat/bagian akan muncul sebagai
  beberapa baris (satu baris per disposisi), supaya tidak ada informasi yang
  tercampur/hilang.
- Tersedia di halaman preview (tabel & kartu mobile) maupun export PDF
  (landscape, kolom otomatis membungkus teks panjang seperti jenis laporan
  lain).
- Filter Tahun & Bulan (berdasarkan tanggal surat diterima) berlaku sama
  seperti jenis laporan lain.
### Notes
- Diuji lengkap: data gabungan terambil benar (perihal surat DAN isi
  disposisi tampil terpisah jelas), filter bulan berfungsi, export PDF
  menghasilkan tabel rapi tanpa teks terpotong, dan seluruh jenis laporan
  lain (Surat Masuk, Surat Keluar, Surat Keluar SPPD, Disposisi) diuji ulang
  untuk memastikan tidak ada regresi.

---

## [1.20.0] - Opsi "Hanya Simpan di Google Drive" (Hemat Penyimpanan Hosting)
### Added
- Toggle baru **"Hanya simpan di Google Drive"** di menu Pengaturan Google Drive
  â€” setelah lampiran berhasil ter-upload ke Drive, file fisiknya **otomatis
  dihapus dari server** untuk menghemat ruang penyimpanan hosting.
- **Jaring pengaman**: bila upload ke Drive **gagal** (jaringan bermasalah,
  izin dicabut, dsb), file lokal **selalu tetap disimpan** â€” opsi ini tidak
  pernah menyebabkan hilangnya satu-satunya salinan lampiran yang ada.
- Kolom nama file di database tetap dicatat (untuk keperluan ikon & nama
  tampilan) meski file fisiknya sudah dihapus; halaman detail otomatis
  memeriksa keberadaan fisik file sebelum menampilkan tautan lokal â€” bila
  sudah dihapus, hanya tombol "Buka di Google Drive" yang tampil (tidak ada
  lagi tautan lokal rusak/404).
- Kolom baru `only_gdrive` pada `tbl_pengaturan_gdrive`.
### Notes
- Diuji lengkap dengan simulasi kedua skenario: (1) Drive gagal â†’ file lokal
  tetap ada, (2) Drive berhasil + opsi aktif â†’ file lokal terhapus otomatis
  dan halaman detail hanya menampilkan link Google Drive tanpa tautan lokal
  yang rusak.
- Berlaku untuk ketiga modul: Surat Masuk, Surat Keluar, Surat Keluar SPPD.

---

## [1.19.3] - Penjelasan & Panduan "Access Blocked" saat Hubungkan Google
### Changed
- Halaman **Pengaturan Google Drive** dan README diperjelas terkait error umum
  `Access blocked: ... has not completed the Google verification process`
  yang muncul saat mencoba **Hubungkan Akun Google** â€” ini terjadi bila email
  yang dipakai login **belum ditambahkan sebagai "Test user"** di OAuth
  consent screen Google Cloud Console (langkah wajib, sebelumnya kurang
  ditekankan di panduan).
- Ditambahkan catatan penting: selama status aplikasi di Google Cloud masih
  **"Testing"**, izin akses **kedaluwarsa otomatis setiap 7 hari** (perlu
  hubungkan ulang setiap minggu) â€” beserta cara menghilangkan batasan ini
  dengan mem-publish aplikasi ke status "In production" lewat tombol
  **PUBLISH APP** di OAuth consent screen.
### Notes
- Tidak ada perubahan kode fungsional â€” murni perbaikan kejelasan panduan
  setelah pengguna melaporkan error ini saat pertama kali mencoba
  menghubungkan akun.

---

## [1.19.2] - Google Drive: Metode OAuth (Akun Google Pribadi)
### Changed
- **Meralat pendekatan v1.19.0:** Service Account ternyata **tidak bisa** upload
  ke folder Google Drive pribadi biasa â€” Google menolak dengan pesan "Service
  Accounts do not have storage quota", karena Service Account tidak memiliki
  kuota penyimpanan sendiri. Metode itu **hanya bekerja** bila folder tujuan
  berada di *Shared Drive* Google Workspace (berbayar).
- **Ditambahkan metode baru: OAuth 2.0** (akun Google pribadi/Gmail biasa) â€”
  bekerja untuk **siapa saja**, tidak perlu Google Workspace. Admin memberi
  izin sekali lewat browser (alur consent standar Google), aplikasi menyimpan
  *refresh token* untuk upload otomatis berikutnya "atas nama" akun tersebut.
- Halaman **Pengaturan Google Drive** dirombak: metode OAuth jadi pilihan
  utama/direkomendasikan (Client ID, Client Secret, tombol "Hubungkan Akun
  Google"), Service Account dipindah ke bagian "Opsi lanjutan" (khusus yang
  memang punya Google Workspace + Shared Drive). Panduan pembuatan kredensial
  diperbarui lengkap mengikuti alur OAuth Client ID (bukan lagi Service
  Account) sebagai langkah utama.
- File baru: `pengaturan/gdrive_connect.php` (mulai alur izin) dan
  `pengaturan/gdrive_callback.php` (terima & simpan hasil izin dari Google).
- `includes/GoogleDriveClient.php` dirombak mendukung dua mode otentikasi
  sekaligus (OAuth & Service Account) lewat named constructor
  (`withOAuth()` / `withServiceAccount()`).
### Security
- Token OAuth (client secret + refresh token) disimpan dengan proteksi yang
  sama seperti kredensial Service Account (dibungkus "penjaga" PHP, disimpan
  `.php` bukan `.json` â€” lihat catatan keamanan v1.19.0).
- Client secret **tidak pernah** dikirim lewat URL/redirect (disimpan
  sementara di session selama proses otorisasi berlangsung).
- Tabel baru menambahkan kolom `auth_method`, `client_id`, `oauth_file`,
  `connected_email` pada `tbl_pengaturan_gdrive`.
### Notes
- Diuji menyeluruh: alur mulai OAuth menghasilkan URL consent Google yang
  benar, status "Terhubung sebagai [email]" tampil setelah simulasi berhasil,
  tombol "Putuskan" menghapus token & menonaktifkan integrasi dengan benar,
  upload surat tetap berhasil normal meski token OAuth tidak valid (best-effort
  tidak berubah dari v1.19.0).
- Ditemukan & diperbaiki lagi: lupa membangun ulang `assets/css/tailwind.min.css`
  setelah memakai class baru (`list-decimal`, `list-inside`) di halaman
  pengaturan â€” nomor urut panduan sempat tidak muncul, sudah di-build ulang
  dan diverifikasi lewat screenshot.

---

## [1.19.1] - Perbaikan Error Sintaks SQL pada Migrasi
### Fixed
- **Bug signifikan:** file migrasi `v1.13.0`, `v1.14.0`, dan `v1.19.0` memakai
  sintaks `ADD COLUMN IF NOT EXISTS` / `ADD INDEX IF NOT EXISTS` yang **tidak
  didukung** oleh sebagian versi MySQL (baru didukung sejak MySQL 8.0.29) â€”
  menyebabkan error `SQL syntax... near 'IF NOT EXISTS'` saat dijalankan di
  server dengan versi MySQL lebih lama.
- Diperbaiki dengan menghapus `IF NOT EXISTS` dari seluruh klausa `ADD COLUMN`
  dan `ADD INDEX` di ketiga file migrasi tersebut â€” sekarang kompatibel
  dengan **semua versi MySQL/MariaDB**. Migrasi tetap hanya perlu dijalankan
  sekali; bila tidak sengaja dijalankan dua kali, akan muncul pesan error
  yang jelas ("Duplicate column name" / "Duplicate key name") alih-alih
  syntax error yang membingungkan.
### Notes
- Diuji ulang menyeluruh: simulasi instalasi lama (hapus dulu index/kolom/
  tabel target) â†’ jalankan ketiga migrasi berurutan â†’ semua berhasil tanpa
  error, struktur tabel terverifikasi benar. Dijalankan kedua kali juga
  menghasilkan pesan error yang jelas dan aman diabaikan.
- **Bila Anda sudah pernah gagal menjalankan salah satu migrasi di atas
  karena error sintaks ini, silakan unduh ulang file migrasinya dan coba
  lagi** â€” belum ada perubahan yang berhasil diterapkan sebelumnya (migrasi
  gagal total di awal, tidak ada yang setengah jalan).

---

## [1.19.0] - Integrasi Google Drive (Cadangan Lampiran Otomatis)
### Added
- **Menu baru "Google Drive"** (khusus Admin, `pengaturan/gdrive.php`) untuk
  mengaktifkan cadangan otomatis lampiran Surat Masuk, Surat Keluar, dan Surat
  Keluar SPPD ke Google Drive setiap kali file diunggah â€” **file tetap tersimpan
  normal di server**, ini murni cadangan tambahan (bukan pengganti).
- Otentikasi memakai **Service Account** Google (server-to-server), bukan login
  Google pribadi tiap user â€” cocok untuk aplikasi internal seperti ini.
- Diimplementasikan **murni PHP + cURL** (`includes/GoogleDriveClient.php`),
  TANPA Composer/SDK resmi Google â€” konsisten dengan pendekatan aplikasi ini
  yang menghindari dependensi berat demi kompatibilitas shared hosting.
- Halaman pengaturan dilengkapi: toggle aktif/nonaktif, input ID Folder Drive,
  upload kredensial (.json), tombol **Uji Koneksi**, catatan error terakhir,
  serta **panduan 7 langkah** lengkap cara membuat kredensial di Google Cloud
  Console (dari nol, termasuk cara membagikan folder ke Service Account).
- Tombol **"Buka di Google Drive"** muncul di halaman detail surat (ketiga
  modul) bila lampiran tersebut berhasil dicadangkan.
- Tabel baru `tbl_pengaturan_gdrive` (baris tunggal) + kolom baru
  `gdrive_file_id`, `gdrive_link` di `tbl_surat_masuk`, `tbl_surat_keluar`,
  `tbl_surat_keluar_sp`.
### Security
- **File kredensial Service Account TIDAK disimpan sebagai `.json` biasa** â€”
  dibungkus dengan "penjaga" PHP (`<?php http_response_code(403); exit(...); ?>`)
  dan disimpan berekstensi `.php`. Bila file ini entah bagaimana diakses
  langsung lewat browser, PHP langsung berhenti tanpa membocorkan isi
  kredensial sama sekali â€” proteksi ini **bekerja di server manapun yang
  menjalankan PHP**, TIDAK bergantung pada `.htaccess`/`AllowOverride` yang
  bisa saja diabaikan tergantung konfigurasi hosting (ditemukan & diverifikasi
  saat pengembangan: `AllowOverride None` adalah default banyak instalasi
  Apache, membuat proteksi berbasis `.htaccess` saja tidak cukup diandalkan).
- Folder `storage/gdrive/` tetap disertai `.htaccess` sebagai lapisan proteksi
  tambahan (defense-in-depth) untuk server yang mendukungnya.
- Upload ke Drive bersifat **best-effort**: bila gagal (jaringan/kredensial
  salah/kuota habis), penyimpanan surat ke server **tetap berhasil normal**,
  pesan error tercatat di halaman pengaturan untuk didiagnosis admin.
- Halaman pengaturan dibatasi khusus level Admin; validasi ketat terhadap
  format file kredensial yang diunggah (harus JSON valid dengan field
  `client_email` & `private_key`).
### Notes
- JWT Service Account (RS256) **diverifikasi valid secara kriptografis**
  memakai kunci RSA uji (tervalidasi ulang dengan public key-nya).
- Proteksi file kredensial **diverifikasi dengan Apache sungguhan** (bukan
  server pengujian) pada kondisi terburuk (`AllowOverride None`) â€” hasil
  akses langsung: HTTP 403, isi respons hanya "Akses ditolak", tanpa
  kebocoran data sama sekali.
- Diuji end-to-end: upload surat dengan lampiran saat Drive aktif (kredensial
  tidak valid) â€” surat tetap tersimpan sukses, kolom Drive tetap kosong,
  error tercatat rapi; saat Drive nonaktif, tidak ada percobaan hubungi Drive
  sama sekali (upload tetap cepat).
- File lama yang sudah ada di server SEBELUM fitur ini aktif tidak otomatis
  dicadangkan â€” fitur ini berlaku untuk upload baru sejak diaktifkan.

---

## [1.18.3] - Perbaikan Teks Tumpang Tindih di Halaman Pengaturan Kertas
### Fixed
- Label **"Bawah (cm)"** pada ilustrasi kertas di menu Pengaturan Kertas tumpang
  tindih dengan teks keterangan di bawahnya ("Kertas A4 Landscape... Margin Atas
  & Bawah maksimal..."). Penyebabnya: label "Bawah" diposisikan absolut
  (`position: absolute`) sehingga tidak mendorong elemen lain di bawahnya
  meski secara visual menjorok keluar dari kotak ilustrasi â€” jarak antar
  elemen yang diberikan sebelumnya tidak memperhitungkan hal ini.
- Diperbaiki dengan menambah jarak yang cukup (dihitung berdasarkan tinggi
  elemen yang menjorok keluar) antara ilustrasi kertas dan teks keterangan
  di bawahnya, sehingga keduanya tidak lagi tumpang tindih di ukuran layar
  manapun.
### Notes
- Diverifikasi lewat screenshot Chrome headless sungguhan â€” kedua teks kini
  terpisah rapi dengan jarak yang jelas.

---

## [1.18.2] - Perbaikan Cetak Meluber ke Halaman Kedua
### Fixed
- **Bug signifikan:** pendekatan "presisi di tengah separuh kanan" dari v1.18.1
  (margin kiri/kanan halaman di-nol-kan, posisi dihitung manual) ternyata
  berisiko membuat cetakan **meluber ke halaman kedua** di sebagian
  browser/printer. Diperbaiki dengan **kembali ke pendekatan sederhana** yang
  terbukti stabil: margin 4-sisi standar langsung dari Pengaturan Kertas,
  konten lebar tetap 148mm rata kanan â€” sama seperti perilaku *default* print
  browser (skala 100%, tanpa positioning kustom tambahan).
- **Ditemukan penyebab akar yang lebih dalam:** tinggi konten lembar disposisi
  (terutama **blangko kosong**) ternyata sudah nyaris memenuhi penuh tinggi
  kertas A4 landscape (210mm), sehingga margin atas+bawah yang lebih besar
  dari nilai kecil tertentu **selalu** berisiko meluber ke halaman 2 â€” ini
  bukan cuma soal cara positioning, tapi keterbatasan ruang fisik.
- Konten dipangkas lebih ringkas (jarak antar bagian dirapatkan, kolom tanda
  tangan diperkecil, baris kosong blangko dikurangi, logo diperkecil khusus
  saat cetak) untuk menambah kelonggaran tanpa mengorbankan keterbacaan.
- Batas maksimal margin **Atas & Bawah** di menu Pengaturan Kertas diturunkan
  dari 5cm menjadi **1,0cm** (nilai yang teruji benar-benar aman untuk kasus
  terberat), disertai keterangan jelas di halaman pengaturan. Margin **Kiri &
  Kanan** tetap sampai 5cm karena tidak memengaruhi jumlah halaman.
### Notes
- **Diuji jauh lebih menyeluruh kali ini:** seluruh 7 data disposisi contoh +
  blangko kosong, pada margin 0,7cm (default) DAN 1,0cm (batas maksimal baru)
  â€” semua terverifikasi tetap 1 halaman lewat Chrome headless sungguhan
  (bukan alat lawas yang sebelumnya terbukti tidak akurat).
- Posisi "presisi simetris di tengah separuh kertas" dari v1.18.1 **ditarik**
  demi keandalan. Hasil cetak sekarang rata kanan sederhana (seperti v1.17.4),
  yang secara visual sudah sangat mendekati tengah karena lebar A5 (148mm)
  hampir pas separuh dari lebar A4 landscape (148,5mm).

---

## [1.18.1] - Cetak Disposisi: Benar-benar Di Tengah Separuh Kertas
### Changed
- Posisi cetak disposisi sebelumnya (v1.17.4) hanya rata kanan dengan margin
  kanan mengikuti Pengaturan Kertas, sementara sisi kiri (menuju garis tengah
  kertas) tidak diperhitungkan sama sekali â€” hasilnya konten terasa "menempel"
  ke tepi kanan alih-alih benar-benar di tengah separuh halamannya.
- Diperbaiki: kertas A4 landscape kini dianggap terbagi 2 di garis tengah
  (148,5mm), dan konten diposisikan **presisi di tengah separuh kanan** â€”
  margin **Kiri** dari Pengaturan Kertas menjadi jarak dari garis tengah ke
  konten, margin **Kanan** menjadi jarak dari konten ke tepi kanan kertas,
  sehingga ruang kosong di kedua sisi konten dalam separuh tersebut benar-benar
  merata/simetris sesuai nilai yang diatur.
- Posisi & lebar konten kini dihitung di **PHP** (nilai mm murni), bukan lewat
  CSS `calc()` â€” diverifikasi `calc()` yang mencampur satuan mm/cm tidak
  konsisten dirender oleh sebagian engine cetak/PDF lawas, sama seperti temuan
  CSS Grid & aspect-ratio sebelumnya. Menghitung nilai akhir di PHP jauh lebih
  portable lintas printer/engine.
### Notes
- **Metode verifikasi ditingkatkan**: ditemukan bahwa alat uji visual yang
  dipakai sebelumnya (wkhtmltopdf) memakai engine rendering sangat lawas yang
  tidak mendukung sebagian CSS modern dengan benar, sehingga sempat memberi
  hasil uji yang salah/menyesatkan. Verifikasi akhir dilakukan memakai Chrome
  headless sungguhan (engine yang sama dengan yang dipakai browser modern
  pengguna) â€” hasilnya presisi: kedua sisi konten dalam separuh kanan kertas
  terukur simetris (selisih <0,5mm) baik dengan margin default (0,7cm) maupun
  margin kustom (diuji dengan 1,5cm).

---

## [1.18.0] - Menu Pengaturan Kertas (Margin Cetak Bisa Diubah Lewat UI)
### Added
- **Menu baru "Pengaturan Kertas"** (khusus Admin, `pengaturan/kertas.php`) untuk
  mengatur margin cetak Lembar Disposisi & Blangko Kosong langsung dari aplikasi
  â€” **tidak perlu lagi mengedit kode** (meralat pendekatan v1.17.5 yang masih
  berupa konstanta hardcode di `config.php`).
- Form dilengkapi ilustrasi visual kertas dengan 4 input margin (Atas, Bawah,
  Kiri, Kanan dalam cm) diposisikan tepat di sisi kertas masing-masing, nilai
  default 0,7cm semua sisi, menerima titik maupun koma sebagai desimal.
- Tabel baru `tbl_pengaturan_cetak` (baris tunggal, mirip pola `tbl_instansi`) â€”
  tabel **baru dan terpisah**, tidak mengubah struktur tabel manapun yang sudah
  ada.
- Perubahan margin **langsung berlaku** ke `disposisi/cetak.php` dan
  `disposisi/cetak_kosong.php` tanpa perlu langkah tambahan apa pun.
- File migrasi `sql/migrations/v1.18.0_pengaturan_cetak.sql` untuk instalasi yang
  sudah berjalan (aman dijalankan berkali-kali).
### Security
- Halaman pengaturan dibatasi khusus level **Admin**.
- Validasi input: margin harus berupa angka antara 0â€“5 cm; nilai di luar rentang
  atau bukan angka ditolak dengan pesan error yang jelas, pengaturan lama tetap
  dipertahankan.
### Notes
- Diverifikasi lengkap end-to-end: ubah margin di form â†’ tersimpan ke database â†’
  langsung tercermin di kedua halaman cetak. Akses staf (non-admin) ditolak.
- Sempat ditemukan bug tampilan (ilustrasi kertas berantakan) karena lupa
  membangun ulang `assets/css/tailwind.min.css` setelah menambah halaman baru
  dengan class yang belum pernah dipakai sebelumnya â€” sudah di-build ulang dan
  diverifikasi benar.

---

## [1.17.5] - Margin Cetak Bisa Diatur Lewat Config
### Added
- 4 konstanta baru di `config/config.php` untuk mengatur margin cetak disposisi
  secara terpisah per sisi: `PRINT_MARGIN_ATAS`, `PRINT_MARGIN_BAWAH`,
  `PRINT_MARGIN_KIRI`, `PRINT_MARGIN_KANAN` (default `'0.7cm'` semua sisi, sesuai
  v1.16.10/v1.17.4). Nilai bisa satuan `cm`, `mm`, atau `in`.
- Berlaku untuk `disposisi/cetak.php` dan `disposisi/cetak_kosong.php` â€” cukup
  ubah nilai di `config.php`, tidak perlu edit file cetak satu per satu.
### Notes
- Diverifikasi: mengubah salah satu konstanta (mis. `PRINT_MARGIN_ATAS`) hanya
  memengaruhi sisi tersebut, sisi lain tetap sesuai nilai config masing-masing.

---

## [1.17.4] - Cetak Disposisi: Posisi Rata Kanan
### Changed
- Posisi cetak lembar disposisi (`disposisi/cetak.php`) dan blangko kosong
  (`disposisi/cetak_kosong.php`) pada kertas A4 landscape diubah dari **rata kiri**
  (v1.16.10) menjadi **rata kanan** â€” separuh kertas di sisi **kiri** yang sekarang
  disisakan kosong (sebelumnya di sisi kanan), masih dengan tujuan yang sama:
  sisa kertas bisa dipakai mencetak satu disposisi lain di kesempatan berikutnya.
- Orientasi landscape dan margin 0,7cm di semua sisi tidak berubah.
### Notes
- Diverifikasi lewat render PDF sungguhan: konten lembar disposisi benar-benar
  menempel rata kanan kertas, area kosong berpindah ke sisi kiri sesuai desain baru.

---

## [1.17.3] - Tabel Responsif untuk Daftar Disposisi
### Added
- Halaman **Disposisi** kini memakai pola tabel responsif yang sama seperti Surat
  Masuk/Keluar/SPPD (sejak v1.12.0): tabel biasa di layar tablet/desktop, otomatis
  berubah jadi **tampilan kartu** di layar HP â€” lebih mudah dibaca & disentuh
  dibanding sebelumnya yang hanya mengandalkan scroll horizontal pada tabel.
- Kartu mobile menampilkan: badge Agenda + Sifat, Tujuan Disposisi, info surat
  terkait, Batas Waktu, badge Status (+ indikator TTD Elektronik bila ada), dan
  tombol aksi (Cetak, Edit, Hapus).
### Notes
- Diverifikasi lewat render visual pada lebar layar 390px: jumlah kartu mobile
  sama persis dengan jumlah baris data pada halaman terkait.

---

## [1.17.2] - Widget "Riwayat Lewati Nomor" Responsif di Mobile
### Fixed
- Widget **"Riwayat Lewati Nomor Terakhir"** (Surat Masuk, Surat Keluar, Surat Keluar
  SPPD) memakai tata letak horizontal tetap (`flex items-center justify-between`)
  tanpa penyesuaian untuk layar sempit. Di HP, ini membuat teks keterangan
  ("Nomor agenda X sengaja dilewati.") terjepit ke kolom sangat sempit sehingga
  terbungkus kata-per-baris, dan tombol Isi/Hapus jadi berantakan.
- Diperbaiki: di layar sempit, tata letak sekarang **menumpuk vertikal** (info
  agenda & keterangan di atas, info user/tanggal di bawahnya, tombol aksi di baris
  terakhir dengan tombol "Isi" full-width mudah disentuh) â€” di layar tablet/desktop
  tetap seperti sebelumnya (horizontal sejajar).
### Notes
- Diverifikasi lewat render visual pada lebar layar 390px (setara HP umum):
  keterangan tampil utuh dalam satu baris wajar, tidak lagi terbungkus per kata.

---

## [1.17.1] - Tata Letak 2 Kolom pada Data Surat di Lembar Disposisi
### Changed
- Tabel data surat pada lembar disposisi (`disposisi/cetak.php`) dan blangko kosong
  (`disposisi/cetak_kosong.php`) diubah dari daftar vertikal panjang (7 baris satu
  kolom) menjadi **2 kolom sejajar**: **No. Agenda, Sifat, Diterima Tgl, Batas
  Waktu** di kolom kiri; **Asal Surat, No. Surat, Kode** di kolom kanan (sejajar
  mulai dari baris No. Agenda) â€” lebih rapi dan hemat tinggi halaman.
- Tata letak 2 kolom ini sengaja dibangun memakai `<table>` HTML murni (bukan CSS
  Grid/Flexbox), karena diverifikasi CSS Grid **tidak konsisten** dirender oleh
  sebagian engine cetak/PDF lawas (termasuk beberapa driver printer/PDF virtual).
  Tabel HTML didukung universal oleh hampir semua engine sejak awal web, sehingga
  jauh lebih aman untuk konteks cetak resmi seperti ini.
### Notes
- Diverifikasi lewat render PDF sungguhan (gambar): kedua kolom benar-benar
  sejajar berdampingan, tidak ada elemen yang tumpang tindih atau salah posisi.

---

## [1.17.0] - Template Perihal Otomatis (Undangan / Disposisi)
### Added
- Field baru **"Jenis Surat"** pada form Tambah & Edit Surat Masuk, dengan 3 pilihan:
  - **Biasa** â€” kolom Perihal tetap isian bebas seperti biasa (tidak ada template).
  - **Undangan** â€” kolom Perihal otomatis terisi template:
    `Hari/Tanggal :`, `Pukul :`, `Acara :`, `Tempat :`, `Keterangan :`
  - **Disposisi** (dari Bupati/Sekda/Asisten) â€” kolom Perihal otomatis terisi
    template: `Disposisi Bupati :`, `Disposisi Sekda :`, `Disposisi Asisten :`
- Template hanya sekadar **isian awal siap edit** di kolom `isi` yang sudah ada
  (bukan kolom/tabel baru) â€” pengguna bebas menghapus, mengubah, atau menambah
  isinya seperti teks biasa setelah template terisi.
- **Aman terhadap isian manual**: template hanya mengisi otomatis bila kolom
  Perihal kosong atau masih persis berisi template sebelumnya. Begitu pengguna
  mengetik/mengubah isinya sendiri, mengganti pilihan Jenis Surat tidak akan
  menimpa tulisan tersebut.
- File baru `assets/js/template-perihal.js`.
### Notes
- Diverifikasi lengkap lewat simulasi interaksi: isi otomatis saat field kosong,
  auto-update saat berpindah antar template, isian manual tidak tertimpa, dan
  data tersimpan utuh (multi-baris) ke database saat form disimpan.

---

## [1.16.10] - Cetak Disposisi: 1 Salinan Landscape, Margin 0,7cm
### Changed
- Meralat pendekatan v1.16.9 (2 salinan identik berdampingan): sekarang **hanya
  SATU salinan** yang dicetak per lembar, bukan dua. Orientasi kertas tetap
  **landscape (horizontal)** â€” karena lebar A5 (148mm) cuma separuh dari lebar
  A4 landscape (297mm), konten diposisikan **rata kiri**, dan separuh kertas di
  sisi kanan sengaja dibiarkan **kosong** (tidak dicetak apa pun). Ini tetap
  menghemat kertas seperti tujuan v1.16.9 (satu lembar A4 bisa menampung 2
  disposisi), tapi setiap proses cetak hanya menghasilkan 1 disposisi jadi â€”
  sisa kertas bisa dipakai mencetak satu disposisi lain di kesempatan berikutnya.
- Margin cetak diseragamkan jadi **0,7cm di semua sisi** (sebelumnya 8mm).
- Preview di layar **tidak berubah sama sekali** â€” tetap satu kolom vertikal
  seukuran A5 seperti biasa; perubahan orientasi & tata letak 1-salinan ini
  hanya berlaku saat benar-benar mencetak (`@media print`).
- Berlaku untuk `disposisi/cetak.php` (lembar disposisi tersimpan) dan
  `disposisi/cetak_kosong.php` (blangko kosong).
### Notes
- Diverifikasi lewat render PDF sungguhan: halaman tercetak `842 x 595 pt`
  (A4 Landscape), menampilkan tepat 1 salinan lembar disposisi rata kiri,
  separuh kertas kanan kosong sesuai desain.

---

## [1.16.9] - Cetak Disposisi 2 Salinan Sekaligus (Hemat Kertas)
### Changed
- Halaman **preview** lembar disposisi (`disposisi/cetak.php`) dan blangko kosong
  (`disposisi/cetak_kosong.php`) tetap tampil seperti biasa di layar â€” satu kolom
  vertikal seukuran A5, tidak ada perubahan tampilan preview sama sekali.
- Saat benar-benar **dicetak** (klik tombol Cetak / Ctrl+P), kertas otomatis
  diposisikan **landscape (horizontal)**, dan konten dicetak sebagai **2 salinan
  identik berdampingan** â€” masing-masing seukuran A5 â€” dengan garis putus-putus
  di tengah sebagai panduan potong. Satu lembar A4 kini menghasilkan 2 lembar
  disposisi jadi, menghemat kertas dibanding satu lembar A4 untuk satu disposisi.
- Ini sengaja berbeda dari orientasi paksa Portrait di v1.16.7 â€” v1.16.7
  mengatasi kasus landscape yang TIDAK disengaja (bug driver printer), sementara
  perubahan ini adalah landscape yang **disengaja** khusus untuk mode cetak-2-salinan.
### Notes
- Diverifikasi lewat render PDF sungguhan: halaman tercetak `842 x 595 pt`
  (A4 Landscape), menampilkan 2 salinan lembar disposisi identik berdampingan,
  data & tata letak lengkap dan benar di kedua salinan.
- Berlaku untuk lembar disposisi tersimpan maupun blangko kosong.

---

## [1.16.8] - Lembar Disposisi Mengisi Penuh A4 (Tanpa Perlu Skala Manual)
### Changed
- Sejak v1.12.1, konten lembar disposisi sengaja dibuat selebar A5 (148mm) meski
  dicetak di kertas fisik A4 â€” menyisakan banyak ruang kosong di sisi kanan.
  Akibatnya, sebagian printer/driver butuh penyesuaian skala manual (mis. 200%)
  supaya ukuran cetakan terasa "pas" dibanding ukuran kertas sungguhan,
  terutama saat dibandingkan dengan lebar A4 landscape (297mm) â€” 148mm hanya
  ~50% dari itu.
- Diperbaiki secara permanen: konten kini melebar mengisi **penuh lebar A4
  portrait** (dibatasi cuma oleh margin 1cm di kedua sisi, area cetak efektif
  ~190mm), dengan ukuran font, padding, dan tinggi kolom tanda tangan
  disesuaikan proporsional. Hasilnya tercetak pas di skala **100% normal**,
  tanpa perlu pengaturan skala apa pun di printer.
- Berlaku untuk `disposisi/cetak.php` (lembar disposisi tersimpan) dan
  `disposisi/cetak_kosong.php` (blangko kosong).
### Notes
- Diverifikasi lewat render PDF sungguhan: halaman tetap A4 Portrait
  (`595 x 842 pt`), dengan konten kini benar-benar mengisi lebar halaman
  secara visual (dibuktikan lewat render gambar).

---

## [1.16.7] - Orientasi Cetak Disposisi Dipaksa Portrait (Vertikal)
### Fixed
- Halaman cetak disposisi (`disposisi/cetak.php` dan `disposisi/cetak_kosong.php`)
  sebelumnya hanya menyatakan `@page { size: A4; }` tanpa orientasi eksplisit â€”
  pada sebagian printer/driver, ini bisa mengikuti setelan default terakhir yang
  dipakai (termasuk kalau kebetulan tersetel landscape/horizontal), menghasilkan
  cetakan miring/melebar yang tidak diinginkan.
- Diperbaiki menjadi `@page { size: A4 portrait; margin: 1cm; }` â€” orientasi
  vertikal (portrait) kini dipaksa eksplisit di CSS, sehingga browser otomatis
  mengatur dialog cetak ke Portrait terlepas dari setelan printer sebelumnya.
### Notes
- Diverifikasi lewat render PDF sungguhan: dimensi halaman `595 x 842 pt` â€” persis
  A4 Portrait (kalau landscape akan terbalik jadi `842 x 595 pt`).

---

## [1.16.6] - Cache Busting Otomatis (Solusi Permanen Cache Browser/Hosting)
### Added
- Fungsi baru `assetUrl()` di `includes/functions.php` â€” membangun URL file CSS/JS
  lokal dengan "stempel versi" di ujungnya (`?v=1.16.6`, mengikuti `APP_VERSION`).
  Diterapkan ke **seluruh** referensi CSS/JS lokal aplikasi (17 lokasi: header,
  footer, login, dashboard, halaman cetak, form dengan autocomplete klasifikasi).
### Changed
- Sebelumnya, mengatasi CSS/JS yang tidak ter-update mengandalkan Service Worker
  (v1.16.4) yang butuh satu kunjungan tambahan untuk pulih, ATAU pengguna melakukan
  hard refresh manual. Sekarang, begitu `VERSION` dinaikkan, URL file otomatis
  berubah â€” memaksa **cache di lapisan manapun** (Service Worker, cache browser
  biasa, bahkan cache bawaan hosting/LiteSpeed yang sering mengaktifkan
  browser-caching agresif secara default) untuk mengambil file baru **seketika**,
  tanpa perlu menunggu revalidasi maupun hard refresh manual dari pengguna.
- `sw.js`: `PRECACHE_ASSETS` disederhanakan (CSS/JS aplikasi dihapus dari daftar
  precache statis karena kini memakai URL ber-versi yang di-cache otomatis oleh
  listener `fetch` saat pertama kali diminta).
### Notes
- Sudah diverifikasi: menaikkan `VERSION` secara langsung mengubah seluruh URL
  aset terkait di halaman manapun, tanpa perlu mengubah kode lain.
- Praktik ke depan: **setiap kali ada perubahan pada file CSS/JS**, `VERSION` akan
  dinaikkan (sudah menjadi kebiasaan standar di setiap update aplikasi ini),
  sehingga masalah "tampilan tidak ter-update" seharusnya tidak berulang lagi.

---

## [1.16.5] - Perbaikan Teks Usang di Halaman Login
### Fixed
- Halaman login masih menampilkan teks bantuan **"Default: admin / admin123"** â€”
  sisa dari versi awal sebelum struktur `tbl_user` disesuaikan ke akun produksi
  sungguhan (lihat v1.5.0). Diganti dengan teks netral yang tidak menyebut
  kredensial spesifik apa pun.
### Notes â€” Penting jika mengalami tampilan login "berantakan/numpuk"
- Jika halaman login tampil tanpa panel kiri (branding) dan elemen-elemen numpuk
  vertikal tanpa gaya, ini **bukan bug di kode versi ini** â€” kode dan CSS hasil
  build sudah diverifikasi bersih dan lengkap. Penyebab paling mungkin: file
  `auth/login.php` di server **belum diganti** dengan versi â‰¥ 1.16.3, sehingga
  halaman tersebut masih mencoba memuat Tailwind dari CDN eksternal
  (`cdn.tailwindcss.com`) yang gagal/diblokir jaringan Anda.
- **Solusi paling aman:** upload ulang **SELURUH isi ZIP terbaru** (timpa semua
  file), bukan hanya file-file yang disebutkan per update â€” supaya tidak ada
  file versi lama yang tertinggal dari update-update sebelumnya. Setelah upload,
  lakukan hard refresh (`Ctrl+Shift+R` / `Cmd+Shift+R`).

---

## [1.16.4] - Perbaikan Cache Service Worker (Tampilan Tidak Ter-update)
### Fixed
- **Bug signifikan:** Service Worker PWA memakai strategi *cache-first* untuk semua file
  CSS/JS (`style.css`, `app.js`, dst) dengan `CACHE_NAME` yang **tidak pernah dinaikkan**
  sejak rilis pertama. Akibatnya, pengguna yang sudah pernah membuka aplikasi ini
  sebelumnya akan **terus-menerus melihat versi CSS/JS lama** dari cache browser mereka,
  walau file di server sudah diperbarui berkali-kali (tema warna, perbaikan visual, dsb)
  â€” gejalanya bisa berupa sidebar kehilangan warna gradien, style rusak/tidak lengkap,
  atau perubahan tampilan yang sudah dirilis tidak pernah muncul di perangkat mereka.
- Diperbaiki dengan dua langkah:
  1. `CACHE_NAME` dinaikkan (`sim-surat-v1` â†’ `sim-surat-v2`) â€” otomatis membersihkan
     seluruh cache lama yang salah pada aktivasi Service Worker berikutnya.
  2. Strategi caching aset statis diganti dari *cache-first* (permanen, tidak pernah
     kadaluarsa) menjadi **stale-while-revalidate**: versi cache tetap dipakai dulu
     (cepat, termasuk saat offline), tapi versi terbaru selalu diambil ulang dari
     server di latar belakang dan menggantikan cache â€” sehingga pembaruan file
     CSS/JS di masa depan **otomatis** terpakai paling lambat di kunjungan berikutnya,
     tanpa perlu lagi menaikkan `CACHE_NAME` secara manual setiap ada perubahan kecil.
### Notes
- Sudah diverifikasi dengan simulasi: pengguna dengan cache lama akan melihat versi
  lama sekali lagi di kunjungan pertama setelah update server, lalu otomatis pulih
  ke versi terbaru di kunjungan berikutnya tanpa tindakan apa pun dari pengguna.
- Kalau tampilan masih belum berubah setelah update ini, coba **hard refresh**
  (Ctrl+Shift+R / Cmd+Shift+R) satu kali, atau hapus data situs (site data) lewat
  pengaturan browser untuk aplikasi ini.

---

## [1.16.3] - Tailwind CSS Production Build (Hapus Warning Console & CDN)
### Changed
- Tailwind CSS sebelumnya dimuat lewat **Play CDN** (`cdn.tailwindcss.com`), yang men-compile
  seluruh utility class secara live di browser setiap kali halaman dibuka. Ini memicu warning
  di console browser ("should not be used in production") dan menambah satu lagi
  ketergantungan CDN eksternal (selain risiko diblokir jaringan intranet, performanya juga
  lebih lambat karena compile ulang di setiap page-load).
- Diganti dengan **build production Tailwind CSS** yang di-compile sekali di sisi development
  menjadi file statis `assets/css/tailwind.min.css` (23,7 KB, sudah di-purge â€” hanya berisi
  utility class yang benar-benar dipakai di aplikasi), lalu di-host langsung di dalam
  aplikasi. Tidak ada lagi kompilasi CSS yang terjadi di browser pengguna, dan warning
  console tersebut otomatis hilang.
- Palet warna tema (lihat v1.16.0/v1.16.1) tetap berfungsi penuh â€” dipetakan lewat CSS
  variable (`var(--brand-600)` dst) yang sudah dirancang sejak awal agar tidak bergantung
  pada compile-time Tailwind config.
- File `tailwind.config.js`, `tailwind.input.css`, dan `package.json` (tooling development)
  disertakan di root proyek untuk kebutuhan build ulang di masa depan (lihat bagian 13
  README â€” **penting dibaca sebelum menambah halaman baru**, karena class Tailwind baru
  yang belum pernah dipakai di file manapun butuh build ulang CSS agar bergaya).
### Notes
- Tidak ada perubahan tampilan yang disengaja â€” hasil visualnya identik dengan sebelumnya,
  hanya cara pemuatan CSS-nya yang berubah (dari CDN live-compile menjadi file statis).

---

## [1.16.2] - Perbaikan Tombol Export PDF Meluber di Layar Sempit
### Fixed
- Pada halaman **Laporan**, tombol "Tampilkan" dan "Export PDF" dipaksa berbagi
  **1 dari 4 kolom grid** yang sama rata bersama tiga dropdown filter (Jenis, Tahun,
  Bulan). Di lebar layar tablet/mobile tertentu, kolom tersebut jadi terlalu sempit
  untuk menampung kedua tombol (yang teksnya tidak boleh terpotong), menyebabkan
  tombol **"Export PDF" meluber keluar batas kartu**.
- Diperbaiki: dropdown filter (3 kolom) dan baris tombol aksi kini dipisah menjadi
  dua baris berbeda. Baris tombol memakai `flex-wrap` sehingga di layar sempit kedua
  tombol otomatis melipat ke baris baru alih-alih meluber keluar kartu.

---

## [1.16.1] - Tema Warna Tersimpan di Server (Konsisten Lintas Perangkat)
### Changed
- Pilihan tema warna (v1.16.0) sebelumnya **hanya tersimpan di browser** (localStorage)
  â€” kalau login dari perangkat/browser lain, atau cache browser dibersihkan, tema akan
  kembali ke default. Sekarang pilihan tema **juga tersimpan di database** (tabel baru
  `tbl_user_settings`, terpisah dari `tbl_user` â€” tidak mengubah tabel yang dipakai
  bersama aplikasi lain), sehingga tema yang sama otomatis diterapkan di perangkat
  manapun user login.
- Server merender atribut `data-theme` langsung di tag `<html>` berdasarkan data
  tersimpan, sehingga halaman langsung tampil dengan tema yang benar sejak awal
  (tidak perlu menunggu JavaScript memuat/mendeteksi tema dari localStorage lagi).
- Setiap kali tema diganti lewat panel pemilih tema, pilihan otomatis dikirim ke
  server (AJAX, `users/save_theme.php`) di samping tetap disimpan ke localStorage
  sebagai cadangan.
### Added
- File migrasi `sql/migrations/v1.16.0_tema_warna.sql` untuk instalasi yang sudah
  berjalan (aman dijalankan berkali-kali, tidak mengubah data lain).
### Security
- Endpoint penyimpanan tema memvalidasi login, token CSRF, dan nama tema terhadap
  daftar preset yang dikenal (menolak nilai sembarangan).

---

## [1.16.0] - Tema Warna yang Bisa Diganti
### Added
- **Pemilih Tema Warna** â€” ikon palet di pojok kanan atas (sebelah avatar user) membuka
  panel 8 pilihan tema: Indigo (default), Biru, Hijau, Teal, Ungu, Merah Muda, Kuning
  Emas, dan Abu Profesional.
- Tema tersimpan otomatis di browser (localStorage) per perangkat â€” tidak perlu login
  ulang atau pengaturan server, dan langsung diterapkan di seluruh halaman termasuk
  layar login, tanpa perlu reload halaman saat mengganti.
- Warna tema diterapkan secara konsisten ke seluruh elemen: sidebar, tombol, badge,
  border fokus input, hingga warna garis grafik "Statistik Surat" di dashboard.
### Technical
- Diimplementasikan murni lewat CSS custom properties (variabel CSS) yang dipetakan
  ke palet warna "brand" Tailwind â€” mengganti tema hanya mengubah atribut
  `data-theme` di `<html>`, tanpa perlu build ulang/compile ulang apa pun.
- Skrip pemulihan tema dijalankan sedini mungkin di `<head>` untuk mencegah kedipan
  (flash) ke tema default sesaat sebelum tema tersimpan diterapkan.

---

## [1.15.0] - Modul Laporan & Export PDF
### Added
- **Menu Laporan baru** (`laporan/index.php`) untuk keempat jenis data: Surat Masuk,
  Surat Keluar, Surat Keluar SPPD, dan Disposisi â€” dengan filter Tahun dan Bulan
  (atau "Semua Bulan"), preview tabel langsung di halaman (responsif: tabel di
  desktop, kartu di mobile).
- **Export ke PDF sungguhan** (`laporan/export_pdf.php`) â€” menghasilkan file PDF
  siap unduh/cetak dengan kop surat resmi (logo + nama instansi, mengikuti data di
  Profil Instansi), tabel rapi (kolom teks panjang otomatis dibungkus agar tidak
  tumpang tindih), nomor halaman otomatis, serta blok tanda tangan pejabat di akhir
  laporan.
- Library **FPDF 1.86** (murni PHP, tanpa composer) disertakan langsung di
  `vendor/fpdf/` â€” kompatibel dengan hosting apa pun, tidak butuh ekstensi PHP
  tambahan maupun akses internet saat generate PDF.
### Notes
- Laporan Disposisi menyertakan kolom Sifat & Status; laporan Surat Masuk/Keluar/SPPD
  menyertakan kolom Kode Klasifikasi.
- Data yang ditandai "Lewati Nomor" (lihat bagian 8 README) otomatis tidak diikutkan
  dalam laporan Surat Masuk/Keluar/SPPD.

---

## [1.14.3] - Chart.js Di-host Lokal (Grafik Dashboard Kosong)
### Fixed
- Grafik **"Statistik Surat Tahun ..."** di dashboard tampak kosong/tidak muncul sama
  sekali â€” bukan karena datanya tidak ada, tapi karena library **Chart.js** dimuat dari
  CDN eksternal (`cdnjs.cloudflare.com`) yang diblokir jaringan intranet/pemerintah
  (masalah yang sama seperti SweetAlert2 di v1.7.1). Data sebenarnya sudah benar
  tersimpan dan terkirim ke halaman, hanya grafiknya yang gagal dirender karena
  library-nya tidak berhasil dimuat.
- Chart.js kini **di-host langsung di dalam aplikasi** (`assets/vendor/chart.umd.min.js`),
  tidak lagi bergantung ke internet sama sekali.
### Notes
- Aplikasi masih memuat **Tailwind CSS**, **Font Awesome** (ikon), dan **Google Fonts**
  dari CDN eksternal. Jika jaringan Anda juga memblokir domain-domain tersebut, gejalanya
  akan terlihat sebagai: tampilan tanpa styling sama sekali (Tailwind), ikon hilang/kotak
  kosong (Font Awesome), atau font berubah ke font default browser (Google Fonts).
  Beri tahu jika ini terjadi, agar bisa di-host lokal juga seperti SweetAlert2 dan Chart.js.

---

## [1.14.2] - Widget "Belum Didisposisi" Difilter Tahun Berjalan
### Fixed
- Kartu statistik dan daftar **"Surat Masuk Belum Didisposisi"** di dashboard sebelumnya
  menghitung dari **semua tahun** sekaligus, sehingga surat lama bertahun-tahun yang
  memang sengaja tidak didisposisi (mis. arsip lama) ikut muncul dan membuat angkanya
  tidak relevan untuk pemantauan harian.
- Diperbaiki: kartu dan daftar tersebut sekarang difilter khusus **tahun berjalan**
  saja, dengan label yang memperjelas ("Belum Didisposisi (2026)", "Surat Masuk Belum
  Didisposisi (Tahun 2026)").

---

## [1.14.1] - Urutan Daftar Disposisi
### Changed
- Daftar **Disposisi** kini diurutkan **tahun terbaru dulu**, lalu **nomor agenda surat
  terbesar dulu** dalam tahun yang sama (konsisten dengan urutan di Surat Masuk, Surat
  Keluar, dan Surat Keluar SPPD). Sebelumnya diurutkan berdasarkan batas waktu terdekat.
- Kolom **Agenda** (nomor agenda + tahun surat terkait) ditambahkan di tabel daftar
  Disposisi untuk memperjelas urutan yang baru.

---

## [1.14.0] - Disposisi Elektronik & Tanda Tangan Digital
### Added
- **Akun Kepala Bagian** (`kabag` / `kabag123`, level Admin) ditambahkan sebagai contoh â€”
  segera edit username, password, nama, dan NIP lewat Manajemen User agar sesuai pejabat
  sungguhan.
- **Tanda Tangan Elektronik** â€” setiap user (menu profil, ikon tanda tangan) bisa mengunggah
  gambar tanda tangannya sendiri (PNG/JPG). Disimpan di tabel baru `tbl_ttd` yang **berdiri
  sendiri**, sengaja tidak menambah kolom apa pun ke `tbl_user` karena tabel tersebut
  dipakai bersama aplikasi lain.
- **Menandatangani Disposisi secara Elektronik** â€” dari halaman cetak disposisi, user level
  Admin (mis. Kepala Bagian) yang sudah punya tanda tangan tersimpan bisa klik "Tanda
  Tangani Elektronik". Hasil cetak otomatis menampilkan gambar tanda tangan + nama +
  NIP + keterangan waktu tanda tangan, menggantikan kolom tanda tangan kosong.
- **Batalkan TTD** â€” bila keliru menandatangani, admin bisa membatalkannya kapan saja
  (mengembalikan ke kondisi belum ditandatangani).
- Badge status "TTD Elektronik" ditampilkan di daftar Disposisi dan kartu disposisi pada
  detail Surat Masuk.
- File migrasi `sql/migrations/v1.14.0_ttd_elektronik.sql` untuk instalasi yang sudah
  berjalan (aman dijalankan berkali-kali, **tidak mengubah struktur `tbl_user`**).
### Security
- Menandatangani dan membatalkan TTD dibatasi hanya untuk user level **Admin**.
- User yang belum mengunggah tanda tangan otomatis diarahkan ke halaman upload saat
  mencoba menandatangani disposisi.

---

## [1.13.0] - Indeks Database untuk Performa
### Added
- Indeks database baru pada kolom-kolom yang paling sering dipakai untuk pencarian &
  pengurutan di seluruh aplikasi:
  - `tbl_user.username` â€” dipakai setiap kali login.
  - `tbl_surat_masuk(tahun, no_agenda)`, `tbl_surat_keluar(tahun, no_agenda)`,
    `tbl_surat_keluar_sp(tahun, no_agenda)` â€” dipakai di setiap halaman daftar surat
    (`ORDER BY tahun DESC, no_agenda DESC` + filter tahun).
  - `tbl_disposisi(status, batas_waktu)` â€” dipakai dashboard dan filter status disposisi.
  - `tbl_klasifikasi.kode` â€” dipakai autocomplete & urutan klasifikasi.
- File migrasi `sql/migrations/v1.13.0_index_performa.sql` untuk instalasi yang sudah
  berjalan (aman dijalankan berkali-kali, tidak mengubah data sama sekali).
### Notes
- Diuji dengan simulasi ~3.500 baris data: query daftar surat berubah dari full table
  scan (`type: ALL`, perlu *filesort*) menjadi pemakaian indeks langsung (`type: range`,
  tanpa *filesort*) â€” waktu eksekusi turun dari ~1,22 ms menjadi ~0,40 ms per query, dan
  akan makin terasa manfaatnya seiring data terus bertambah.

---

## [1.12.3] - Perbaikan Cetak Miring di Printer Kertas A4
### Fixed
- Halaman cetak disposisi meminta ukuran halaman **A5** (`@page { size: A5 }`), padahal
  banyak printer kantor hanya dimuati kertas fisik **A4**. Ketidakcocokan ini membuat
  sebagian driver printer bingung dan mencetak konten **miring/rotasi**.
- Diperbaiki: `@page` kini diset ke **A4** (mengikuti kertas fisik yang benar-benar dimuat
  printer), sementara konten tetap diformat & diposisikan seukuran A5 (lebar 148mm) di
  bagian atas kertas â€” hasil cetak tetap rapi tanpa terpotong/rotasi, dan bisa dipotong
  manual jadi A5 bila diinginkan.

---

## [1.12.2] - Perbaikan Menu Dashboard Selalu Aktif
### Fixed
- Menu **Dashboard** di sidebar tetap ter-highlight (aktif) di halaman manapun, bukan
  hanya saat benar-benar berada di dashboard. Penyebabnya: pengecekan hanya mencocokkan
  nama file `index.php`, padahal hampir semua modul juga punya file bernama `index.php`
  (`surat_masuk/index.php`, `klasifikasi/index.php`, `backup/index.php`, dst).
  Diperbaiki dengan memastikan folder saat ini bukan salah satu folder modul yang dikenal
  sebelum menandai Dashboard sebagai aktif.

---

## [1.12.1] - Ukuran Kertas Disposisi A5
### Changed
- Ukuran kertas cetak **Lembar Disposisi** (`disposisi/cetak.php`) dan **Blangko Disposisi
  Kosong** (`disposisi/cetak_kosong.php`) diubah dari A4 menjadi **A5**, termasuk
  penyesuaian ukuran font, padding, dan tinggi kolom tanda tangan agar konten tetap
  rapi dan muat dalam satu halaman A5.
### Notes
- Jika saat dicetak sungguhan ternyata konten melebihi satu halaman A5 (mis. isi
  disposisi sangat panjang), beri tahu agar bisa disesuaikan lebih lanjut.

---

## [1.12.0] - Urutan Daftar & Tabel Responsif
### Changed
- Urutan daftar **Surat Masuk**, **Surat Keluar**, dan **Surat Keluar SPPD** kini konsisten:
  **tahun terbaru dulu**, lalu **nomor agenda terbesar dulu** dalam tahun yang sama, dengan
  tanggal sebagai penentu tambahan jika ada nomor agenda yang kebetulan sama. Sebelumnya
  diurutkan murni berdasarkan tanggal, yang bisa membingungkan jika ada surat yang dicatat
  belakangan dengan tanggal surat lebih lama.
### Added
- **Tabel responsif** pada ketiga daftar surat: di layar sedang ke atas (tablet/desktop)
  tetap tampil sebagai tabel biasa, tapi di layar HP otomatis berubah jadi **tampilan kartu**
  yang lebih mudah dibaca dan disentuh (bukan sekadar tabel yang di-scroll ke samping).
  Semua aksi (Detail, Edit, Disposisi, Cetak, Hapus) tetap tersedia di kartu mobile.

---

## [1.11.0] - Auto-generate No. Surat (Surat Keluar & SPPD)
### Added
- Field **No. Surat** pada form Tambah Surat Keluar dan Surat Keluar SPPD kini **otomatis
  terisi** dengan format `{kode klasifikasi}/{no. agenda}/{tahun}` â€” mengikuti pola nomor
  surat resmi yang sudah dipakai (mis. `900.1.14.3/245/2026`).
- Terisi otomatis saat memilih **kode klasifikasi** dari autocomplete, dan otomatis
  diperbarui (lewat endpoint AJAX) saat **tahun** diubah, agar nomor agenda yang dipakai
  selalu sesuai tahun yang dipilih.
- **Tetap bisa diedit manual** kapan saja â€” begitu field No. Surat diketik ulang secara
  manual, sistem berhenti menimpanya meskipun kode klasifikasi/tahun diganti lagi setelahnya.
- Endpoint baru `surat_keluar/next_agenda.php` dan `surat_keluar_sp/next_agenda.php`
  (memerlukan login) untuk mengambil nomor agenda berikutnya sesuai tahun secara real-time.
### Notes
- Nomor agenda yang ditampilkan sebagai preview dihitung saat halaman dibuka/tahun diganti;
  jika dua pengguna membuka form tambah secara bersamaan pada detik yang sama, salah satu
  mungkin perlu menyesuaikan nomor secara manual sebelum submit (kasus yang sangat jarang
  terjadi pada penggunaan normal kantor).

---

## [1.10.0] - Nomor yang Dilewati Kini Bisa Diedit
### Changed
- **Mekanisme penanda "Lewati Nomor" diganti** dari kolom `file` (v1.9.0) menjadi kolom
  `isi` (persis teks `[DILEWATI]`) â€” lebih mudah dikenali langsung dari isi surat, dan
  membebaskan kolom `file` untuk fungsi aslinya (lampiran).
- **Nomor yang dilewati kini BISA diedit langsung** untuk diisi data surat sungguhan â€”
  membalik keputusan v1.9.1 yang sebelumnya sengaja tidak mengizinkan ini. Alur baru lebih
  aman: mengedit record yang sudah ada di tempat (tanpa hapus-lalu-buat-ulang) tidak
  berisiko bentrok dengan nomor lain, karena `no_agenda` tidak berubah.
- Halaman **Edit** (Surat Masuk, Surat Keluar, Surat Keluar SPPD) untuk record hasil skip
  kini menampilkan banner info + mengosongkan field placeholder (No. Surat, Asal
  Surat/Tujuan, Perihal, Keterangan) agar siap diisi data sungguhan.
- Halaman **Detail** untuk record hasil skip kini bisa dibuka (sebelumnya diblokir),
  menampilkan banner info dengan tombol pintasan "Isi Sekarang".
- Widget "Riwayat Lewati Nomor Terakhir" mendapat tombol **"Isi"** baru (di samping tombol
  Hapus yang sudah ada) untuk langsung menuju form edit.
### Fixed
- Referensi ke konstanta lama `SKIP_MARKER_FILE` (sudah tidak ada) di `edit.php` dan
  `detail.php` ketiga modul â€” berpotensi menyebabkan *fatal error* saat diakses.

---

## [1.9.1] - Hapus Riwayat Lewati Nomor
### Added
- Tombol **Hapus** pada setiap baris di "Riwayat Lewati Nomor" (Surat Masuk, Surat Keluar,
  Surat Keluar SPPD) â€” untuk membatalkan skip yang salah input jumlah/keterangan.
  Menghapus riwayat akan **mengembalikan nomor** yang sebelumnya dilewati sehingga bisa
  dipakai lagi oleh surat berikutnya. Dilengkapi konfirmasi SweetAlert dengan peringatan
  jelas soal efeknya.
- Mengubah **jumlah/rentang** nomor yang sudah di-skip secara langsung (edit) sengaja
  tidak disediakan â€” berisiko konflik jika sudah ada surat baru yang terlanjur memakai
  nomor setelahnya. Alur yang aman: hapus riwayat yang salah, lalu lakukan "Lewati Nomor"
  ulang dengan jumlah yang benar.

---

## [1.9.0] - Fitur "Lewati Nomor Agenda" (Tanpa Tabel Baru)
### Added
- Fitur **Lewati Nomor** pada Surat Masuk, Surat Keluar, dan Surat Keluar SPPD â€” berguna
  saat ada nomor agenda yang sengaja tidak dipakai di aplikasi (mis. sudah dipakai manual
  di buku agenda fisik di luar sistem). Tombol "Lewati Nomor" di setiap halaman daftar,
  input jumlah nomor yang ingin dilewati + keterangan opsional.
- Bar info "Nomor agenda berikutnya" ditampilkan di atas setiap daftar surat.
- Riwayat "Lewati Nomor" terakhir ditampilkan di bawah masing-masing daftar surat (siapa,
  kapan, rentang nomor, dan alasan).
- **Diimplementasikan tanpa tabel atau kolom baru sama sekali** â€” nomor yang dilewati
  dicatat sebagai satu baris "penanda" di tabel surat itu sendiri (memakai kolom `file`
  sebagai penanda tersembunyi dan `keterangan` untuk ringkasan), sehingga cukup
  mengandalkan struktur tabel yang sudah ada. Baris penanda ini otomatis disaring dari
  daftar surat biasa, dashboard, grafik, dan tidak bisa diakses langsung lewat detail/edit.
- Tidak perlu migrasi database apa pun untuk fitur ini â€” kompatibel langsung dengan
  instalasi yang sudah berjalan.

---

## [1.8.0] - Pagination Klasifikasi & Perbaikan Kompatibilitas Hosting
### Added
- Halaman **Klasifikasi Surat** kini memakai pagination (15 data/halaman) â€” sebelumnya
  memuat seluruh data sekaligus tanpa batas, kurang praktis untuk daftar klasifikasi
  yang panjang.
### Fixed
- **Bug kompatibilitas hosting:** halaman Klasifikasi bisa mengalami *fatal error* (HTTP 500)
  di server yang tidak mengaktifkan ekstensi PHP `mbstring` (dipakai oleh `mb_strimwidth()`
  untuk memotong teks nama klasifikasi yang panjang). Diganti dengan fungsi `truncateText()`
  yang otomatis memakai cara alternatif bila `mbstring` tidak tersedia, sehingga aplikasi
  tetap berjalan normal di hosting manapun.

---

## [1.7.1] - SweetAlert2 Di-host Lokal
### Fixed
- Konfirmasi hapus (SweetAlert2) dimuat dari CDN eksternal (`cdnjs.cloudflare.com`), yang
  kerap **diblokir jaringan intranet/pemerintah**. Jika CDN gagal dimuat, konfirmasi jatuh
  ke dialog `confirm()` bawaan browser (tetap berfungsi, tapi tidak bergaya SweetAlert).
- File SweetAlert2 kini **di-host langsung di dalam aplikasi** (`assets/vendor/sweetalert2.all.min.js`),
  tidak lagi bergantung ke internet sama sekali â€” konfirmasi hapus bergaya SweetAlert kini
  dijamin tampil konsisten di semua modul (Surat Masuk, Surat Keluar, Surat Keluar SPPD,
  Disposisi, Klasifikasi, Manajemen User, Backup & Restore).

---

## [1.7.0] - Modul Surat Keluar SPPD
### Added
- Menu & modul baru **Surat Keluar SPPD** (Surat Perintah Perjalanan Dinas), dengan
  tabel terpisah `tbl_surat_keluar_sp` (struktur identik dengan `tbl_surat_keluar`).
- CRUD lengkap: daftar (pencarian, filter tahun, pagination), tambah, detail, edit, hapus
  â€” termasuk autocomplete klasifikasi dan upload lampiran (folder `uploads/surat_keluar_sp/`
  tersendiri, terpisah dari Surat Keluar biasa).
- File migrasi `sql/migrations/v1.7.0_surat_keluar_sp.sql` untuk instalasi yang sudah
  berjalan (tidak perlu re-import seluruh `sql/database.sql`).

---

## [1.6.0] - Mode Kompatibilitas Password (Shared Database)
### Fixed
- **Bug kritis:** setelah login berhasil, hash password otomatis ditulis ulang menjadi
  bcrypt (fitur "auto-upgrade" di v1.5.0). Ini menyebabkan konflik pada instalasi yang
  tabel `tbl_user`-nya dipakai bersama oleh **aplikasi lain** yang masih mengharapkan
  format MD5 murni â€” akibatnya password seperti "berubah sendiri" dan login berikutnya
  bisa gagal di salah satu aplikasi.
### Changed
- Perilaku auto-upgrade ke bcrypt **dihapus secara default**. Ditambahkan konstanta
  `LEGACY_PASSWORD_MODE` di `config/config.php` (default: `true`) yang membuat aplikasi
  ini **selalu menyimpan & memverifikasi password sebagai MD5**, sama seperti aplikasi
  lama yang berbagi database â€” mencegah konflik total.
- Menu Tambah/Edit User kini menyimpan password baru memakai fungsi `hashPassword()`
  yang mengikuti mode di atas (MD5 saat mode legacy aktif), bukan lagi bcrypt langsung.
- Jika di kemudian hari aplikasi ini menjadi satu-satunya sistem yang mengelola
  `tbl_user` (tidak ada aplikasi lain berbagi tabel), set `LEGACY_PASSWORD_MODE` ke
  `false` agar password baru memakai bcrypt yang lebih aman, dan hash lama tetap
  di-upgrade otomatis saat pemiliknya berhasil login.

---

## [1.5.1] - Perbaikan Pagination
### Fixed
- Pagination di **Surat Masuk**, **Surat Keluar**, dan **Disposisi** sebelumnya merender
  seluruh nomor halaman sekaligus (bisa ratusan tombol untuk dataset besar), menyebabkan
  tampilan meluber di layar HP dan halaman aktif tidak pernah terlihat.
- Diganti dengan komponen pagination ringkas: tombol Sebelumnya/Berikutnya, beberapa nomor
  halaman di sekitar halaman aktif (mis. `1 ... 165 166 167 ... 342`), serta kolom
  **"Ke halaman"** untuk lompat langsung ke nomor halaman tertentu.
- Sudah diuji dengan simulasi 3.415 data (342 halaman).

---

## [1.5.0] - Penyesuaian Struktur Tabel User
### Changed
- Struktur `tbl_user` disesuaikan persis dengan skema asli milik pengguna:
  `id_user, username, password, nama, nip, admin` (menggantikan skema sebelumnya yang
  memakai `level` enum, `foto`, `status`, `created_at`).
- Kolom `password` dilebarkan ke `varchar(255)` (dari `varchar(35)`) agar dapat menampung
  hash bcrypt modern (60 karakter), sambil tetap kompatibel dengan hash MD5 lama (32 karakter).
### Added
- Login kini mendukung hash password **MD5 legacy** dari sistem lama. Begitu pemilik akun
  berhasil login, hash otomatis di-upgrade ke bcrypt tanpa tindakan tambahan.
- Kolom `admin` (tinyint) dipakai sebagai penentu level akses: nilai `1` = Admin (akses penuh),
  nilai lain = Staf (akses terbatas). Nilai asli non-standar (mis. `2`, `3` dari sistem lama)
  tetap ditampilkan sebagai catatan di halaman Manajemen User.
- Field **NIP** ditambahkan ke form Tambah/Edit User.

---

## [1.4.1] - Perbaikan Link Backup & Restore
### Fixed
- Menu "Backup & Restore" menghasilkan URL ganda (`/backup/backup/index.php`) karena daftar
  folder modul pada deteksi otomatis `BASE_URL` belum menyertakan folder `backup`.

---

## [1.4.0] - Backup & Restore Database
### Added
- Modul **Backup & Restore Database** (khusus Admin): buat backup penuh (struktur + data)
  ke file `.sql`, restore dari file tersimpan di server atau dari file upload, backup
  pengaman otomatis sebelum setiap restore, serta unduh/hapus file backup.
- Implementasi murni PHP + PDO (tanpa `mysqldump`/`shell_exec()`), sehingga tetap berjalan
  di shared hosting.
- Folder `backups/` dilindungi `.htaccess` agar tidak bisa diakses langsung lewat URL.
### Fixed
- Pengecekan level admin (`requireAdmin()`) dibuat toleran terhadap spasi dan perbedaan
  huruf besar/kecil pada data level, mengatasi kasus "Anda tidak memiliki akses ke halaman
  ini" yang keliru muncul untuk akun admin yang sah.

---

## [1.3.0] - Konfigurasi Base URL
### Added
- Konstanta `APP_BASE_URL` di `config/config.php` untuk mengatur base URL aplikasi secara
  eksplisit (opsional). Jika dikosongkan, base URL tetap dideteksi otomatis seperti sebelumnya.

---

## [1.2.0] - Autocomplete Klasifikasi & Perbaikan Tombol Cetak
### Added
- Field "Klasifikasi Kode" pada form Surat Masuk & Surat Keluar (tambah/edit) diganti
  menjadi kotak pencarian dengan autocomplete (cari berdasarkan kode maupun nama).
### Fixed
- Tombol "Kembali" pada halaman cetak disposisi tidak berfungsi karena memakai
  `javascript:history.back()`, yang gagal saat halaman dibuka di tab baru (tidak ada
  riwayat untuk dituju). Diganti dengan URL tujuan yang pasti (`surat_masuk/detail.php`).

---

## [1.1.0] - Cetak Blangko Disposisi Kosong
### Added
- Fitur cetak **blangko lembar disposisi kosong** langsung dari surat masuk (kop surat &
  data surat otomatis terisi, kolom disposisi dikosongkan untuk diisi manual), dapat
  dicetak meski surat belum memiliki data disposisi tersimpan.

---

## [1.0.0] - Rilis Awal
### Added
- Modul **Surat Masuk** & **Surat Keluar**: pencatatan, pencarian, filter tahun, upload
  lampiran, nomor agenda otomatis.
- Modul **Disposisi**: dibuat dari surat masuk, status Proses/Selesai, badge Terlambat
  otomatis, cetak lembar disposisi dengan kop surat resmi.
- Modul **Klasifikasi Surat** dan **Profil Instansi** (kop surat).
- **Manajemen User** dengan level Admin/Staf.
- **Dashboard** dengan statistik & grafik surat masuk/keluar per bulan.
- Login dengan session & proteksi CSRF di seluruh form.
- Dukungan **PWA** (manifest, service worker, halaman offline).
- UI modern & responsif berbasis Tailwind CSS.


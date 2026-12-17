# SIM-Surat â€” Bagian Perekonomian

**Versi: 1.44.0** &middot; lihat [CHANGELOG.md](./CHANGELOG.md) untuk riwayat lengkap setiap perubahan.

Aplikasi administrasi Surat Masuk, Surat Keluar, dan Disposisi berbasis **PHP native + MySQL (PDO)**, dengan UI modern (Tailwind CSS), responsive, dan mendukung **PWA** (bisa di-*install* ke layar HP/desktop, punya halaman offline dasar).

Dibangun mengikuti struktur database yang sudah Anda miliki (`masjokow_ams`): `tbl_surat_masuk`, `tbl_surat_keluar`, `tbl_disposisi`, `tbl_klasifikasi`, `tbl_instansi`, dan `tbl_user` (username, password, nama, nip, admin) â€” plus tabel baru `tbl_surat_keluar_sp` (Surat Keluar SPPD, struktur sama dengan `tbl_surat_keluar`), 1 kolom baru `status` pada `tbl_disposisi` untuk menandai Proses/Selesai, dan kolom `password` pada `tbl_user` dilebarkan ke `varchar(255)` agar mendukung hash modern (lihat bagian 3).

> **Cara cek versi yang sedang Anda pakai:** lihat file `VERSION` di root folder, atau lihat pojok kiri bawah sidebar aplikasi / footer halaman login setelah login.

---

## 1. Kebutuhan Server

- PHP 8.0 ke atas (ekstensi `pdo_mysql` wajib; `gd` disarankan â€” dipakai untuk QR Code di cetak disposisi, tanpanya cetak tetap jalan normal tanpa QR; `fileinfo` disarankan)
- MySQL / MariaDB 10.5+
- Web server: Apache (XAMPP/Laragon) atau Nginx

## 2. Instalasi

1. **Salin folder** `sim-surat/` ke direktori web server Anda, misalnya:
   - XAMPP: `htdocs/sim-surat`
   - Laragon: `www/sim-surat`
2. **Buat database** dan impor skema:
   - Buka phpMyAdmin â†’ buat database baru (atau biarkan, karena script sudah `CREATE DATABASE IF NOT EXISTS`)
   - **Instalasi baru:** impor file `sql/database.example.sql` (lengkap, termasuk semua tabel)
   - **Instalasi yang sudah berjalan** (sudah ada data produksi): jangan re-import `database.sql` â€” cukup jalankan file migrasi yang sesuai di folder `sql/migrations/` untuk menambahkan perubahan terbaru saja (mis. `sql/migrations/v1.7.0_surat_keluar_sp.sql` untuk menambah tabel Surat Keluar SPPD)
3. **Atur koneksi database**: salin `config/database.example.php` menjadi `config/database.php`, lalu isi nama database, username, dan password sesuai server Anda. File `config/database.php` tidak disertakan di repository karena berisi konfigurasi lokal.
4. **Set permission folder upload** (agar bisa menyimpan lampiran & logo):
   ```
   uploads/surat_masuk/
   uploads/surat_keluar/
   uploads/surat_keluar_sp/
   uploads/ttd/
   uploads/logo/
   ```
   Pastikan folder ini writable oleh web server (`chmod -R 775 uploads` di Linux).
5. Buka di browser: `http://localhost/sim-surat/`

## 3. Login

Skema database publik tidak menyertakan akun pengguna, data instansi, surat, atau disposisi. Untuk instalasi baru, buat akun Admin Anda sendiri setelah mengimpor skema:

```sql
INSERT INTO tbl_user (username, password, nama, nip, admin)
VALUES ('admin_anda', MD5('password_baru_anda'), 'Administrator', '', 1);
```

Ganti nilai contoh tersebut dengan username, password, dan nama yang Anda pilih. Tabel pengguna yang sudah dipakai oleh sistem lama dapat tetap digunakan. Mode kompatibilitas password di `config/config.php` tetap aktif secara default agar perubahan password kompatibel dengan aplikasi lain yang berbagi tabel `tbl_user`.
## 4. Fitur Utama

- **Dashboard** â€” statistik jumlah surat, grafik surat masuk/keluar per bulan, daftar disposisi yang perlu perhatian (mendekati/lewat batas waktu)
- **Surat Masuk** â€” pencatatan, pencarian, filter tahun, upload lampiran (PDF/Gambar/Office â€” bisa langsung dari kamera HP saat diunggah dari mobile, dengan cadangan otomatis ke Google Drive bila diaktifkan â€” lihat bagian 7), nomor agenda otomatis, autocomplete kode klasifikasi, template Perihal otomatis untuk surat Undangan/Disposisi
- Saat nomor surat masuk sudah tercatat, form meminta konfirmasi sebelum tetap menyimpan nomor duplikat.
- **Surat Keluar** â€” sama seperti surat masuk, dengan field tujuan surat. No. Surat otomatis terisi format `kode klasifikasi/no. agenda/tahun`, tetap bisa diedit manual
- **Surat Keluar SPPD** â€” modul terpisah untuk Surat Perintah Perjalanan Dinas (tabel & folder upload sendiri, format sama seperti Surat Keluar, termasuk auto-generate No. Surat)
- **Lewati Nomor Agenda** â€” pada Surat Masuk, Surat Keluar, dan Surat Keluar SPPD; berguna jika ada nomor yang sengaja dipakai manual di luar sistem. Nomor yang dilewati **tetap bisa diedit kapan saja** untuk diisi data surat sungguhan (lihat bagian 16 di bawah). Diimplementasikan tanpa tabel/kolom database tambahan apa pun
- **Skip Otomatis** â€” Admin dapat mengatur jumlah nomor agenda yang dilewati setiap hari secara terpisah untuk Surat Keluar dan SPPD, melalui skrip cron server.
- **Disposisi** â€” dibuat langsung dari detail surat masuk; punya status **Proses/Selesai** dan badge **Terlambat** otomatis berdasarkan batas waktu
- **Cetak Disposisi** â€” lembar disposisi resmi dengan kop surat, dilengkapi **QR Code** (format `{tahun surat}-{no agenda}`) yang bisa dipindai lewat menu **Scan QR Disposisi** (lihat bagian 14) untuk entri cepat via mobile. Preview di layar tampil vertikal seukuran A5; saat **dicetak**, kertas otomatis diposisikan **landscape rata kanan** (hemat kertas â€” separuh kertas kiri otomatis tersisa kosong untuk disposisi lain). Margin bisa diatur lewat menu **Pengaturan Kertas** (lihat bagian 6), default 0,7cm semua sisi. Tersedia juga **cetak blangko kosong** dari surat masuk yang belum punya disposisi (untuk diisi manual, juga dilengkapi QR Code yang sama)
- **Klasifikasi Surat** â€” master kode klasifikasi, dicari via autocomplete saat input surat
- **Profil Instansi** â€” pengaturan kop surat (nama instansi, alamat, pejabat penandatangan, logo) â€” khusus **Admin**
- **Manajemen User** â€” tambah/edit/hapus user, level Admin/Staf â€” khusus **Admin**
- **Tanda Tangan Elektronik & Disposisi Digital** â€” setiap user bisa unggah tanda tangan sendiri; user level Admin (mis. Kepala Bagian) atau Kepala Instansi bisa menandatangani disposisi secara elektronik, hasil cetak otomatis menampilkan gambar tanda tangan (lihat bagian 13 di bawah)
- **Pengaturan TTE Disposisi** â€” Admin dapat mengaktifkan atau menonaktifkan penandatanganan elektronik lewat menu Pengaturan TTE Disposisi.
- **Backup & Restore Database** â€” khusus **Admin**, lihat detail di bagian 6
- **Laporan & Export PDF** â€” rekap Surat Masuk/Keluar/SPPD/Disposisi per tahun & bulan, preview di layar atau unduh sebagai PDF dengan kop surat resmi (lihat bagian 15)
- **Tema Warna** â€” 8 pilihan tema warna, tersimpan per akun di server (konsisten di perangkat manapun) â€” lihat bagian 5
- **Pengaturan Role** â€” 3 role (Admin, **Kepala Instansi** â€” baru, dan Staf), akses tiap modul bisa diatur khusus untuk Staf & Kepala Instansi lewat menu Pengaturan Role â€” lihat bagian 9
- **Log Aktivitas** â€” mencatat otomatis setiap akses modul (nama, IP, modul, waktu), bisa dihapus oleh Admin â€” lihat bagian 10
- **Riwayat Versi** â€” lihat isi CHANGELOG.md langsung di aplikasi (semua user) â€” lihat bagian 11
- **PWA** â€” aplikasi bisa di-*install* dari browser, memiliki halaman offline dasar

## 5. Tema Warna

Klik ikon **palet** di pojok kanan atas (sebelah avatar user) untuk membuka pemilih tema. Tersedia 8 pilihan: **Indigo** (default), **Biru**, **Hijau**, **Teal**, **Ungu**, **Merah Muda**, **Kuning Emas**, dan **Abu Profesional**.

- Tema diterapkan **langsung tanpa reload halaman** â€” cukup klik salah satu bulatan warna.
- **Tersimpan per akun di server** (tabel `tbl_user_settings`, terpisah dari `tbl_user` â€” tidak mengubah tabel yang dipakai bersama aplikasi lain) â€” jadi tema yang sama otomatis muncul di perangkat/browser manapun Anda login, tidak hilang meski cache browser dibersihkan.
- Berlaku konsisten ke seluruh halaman: sidebar, tombol, badge status, border saat mengetik di formulir, sampai warna garis grafik di dashboard.
- Halaman cetak (Disposisi, Laporan PDF) sengaja **tidak** ikut berubah warna â€” dokumen resmi tetap hitam-putih standar, sesuai kelaziman surat-menyurat resmi.

**Ingin menambah pilihan tema baru?** Tambahkan satu blok `:root[data-theme="nama-tema"] { --brand-50: ...; --brand-600: ...; ... }` di `assets/css/style.css`, satu entri di array `SIM_SURAT_THEMES` pada `assets/js/app.js`, dan satu entri baru di fungsi `themePresets()` pada `includes/functions.php` (dipakai untuk validasi di server saat menyimpan pilihan).

## 6. Pengaturan Kertas (Margin Cetak Disposisi)

Menu **Pengaturan Kertas** (khusus Admin) mengatur margin cetak Lembar Disposisi & Blangko Kosong, dalam satuan cm, diatur terpisah untuk sisi Atas, Bawah, Kiri, dan Kanan.

Hasil cetak diposisikan **rata kanan** kertas A4 landscape (separuh kiri kertas otomatis tersisa kosong, siap dipakai mencetak disposisi lain â€” lihat bagian 4). Margin **Kanan** = jarak dari konten ke tepi kanan kertas; margin **Kiri** dalam konteks ini tidak terlalu berpengaruh secara visual (karena area kiri memang sengaja dikosongkan), tapi tetap tersedia untuk fleksibilitas printer tertentu.

- Nilai default pabrik: **0,7 cm** di semua sisi.
- **Margin Atas & Bawah dibatasi maksimal 1,0cm** â€” isi lembar disposisi (terutama blangko kosong) sudah nyaris memenuhi penuh tinggi kertas A4 landscape (210mm); margin lebih besar dari itu berisiko membuat cetakan meluber ke halaman kedua. Ini keterbatasan ruang fisik, bukan sekadar batasan aplikasi.
- **Margin Kiri & Kanan** aman sampai 5cm karena tidak memengaruhi jumlah halaman (lebar landscape 297mm jauh lebih lega).
- Perubahan **langsung berlaku** ke kedua halaman cetak, tidak perlu langkah tambahan.
- Boleh pakai titik atau koma sebagai pemisah desimal (mis. `0.7` atau `0,7`).

## 7. Integrasi Google Drive (Cadangan Lampiran)

Menu **Google Drive** (khusus Admin) mengaktifkan cadangan otomatis untuk lampiran Surat Masuk, Surat Keluar, dan Surat Keluar SPPD â€” setiap kali file diunggah, salinannya juga otomatis dikirim ke folder Google Drive yang Anda tentukan. **File tetap tersimpan normal di server** seperti biasa; ini murni cadangan tambahan, bukan pengganti.

Saat surat **dihapus** atau lampirannya **diganti** lewat Edit, file terkait di Google Drive ikut dihapus otomatis (best-effort â€” kalau hapus di Drive gagal, penghapusan/perubahan data di server tetap berhasil normal).

Tersedia **2 metode otentikasi**:

| Metode | Butuh Google Workspace? | Kapan dipakai |
|---|---|---|
| **OAuth (akun Google pribadi)** â€” direkomendasikan | Tidak, akun Gmail biasa cukup | Kebanyakan kasus |
| Service Account | **Ya**, wajib pakai [Shared Drive](https://developers.google.com/workspace/drive/api/guides/about-shareddrives) | Hanya bila sudah punya Google Workspace berbayar |

> Service Account **tidak bisa** dipakai untuk folder Drive pribadi biasa â€” Google akan menolak dengan pesan "Service Accounts do not have storage quota", karena Service Account tidak memiliki kuota penyimpanan sendiri. Untuk akun Gmail biasa, **selalu gunakan metode OAuth**.

### Cara Mengaktifkan â€” Metode OAuth (Sekali Saja)

1. Buka [Google Cloud Console](https://console.cloud.google.com), buat project baru (atau pakai yang sudah ada).
2. Menu **APIs & Services â†’ Library**, cari "Google Drive API", klik **Enable**.
3. Menu **APIs & Services â†’ OAuth consent screen**. Pilih User Type **External**, isi nama aplikasi bebas (mis. "SIM-Surat"), email Anda sebagai support email. Pada bagian **Test users**, klik **+ ADD USERS** dan tambahkan alamat Gmail yang akan dipakai untuk menyimpan lampiran â€” **wajib diisi**, kalau dilewati akan muncul error `Access blocked: ... has not completed the Google verification process` saat menghubungkan akun nanti.
4. Menu **APIs & Services â†’ Credentials â†’ Create Credentials â†’ OAuth client ID**. Application type: **Web application**.
5. Pada **Authorized redirect URIs**, tambahkan persis: `https://domain-anda.com/pengaturan/gdrive_callback.php` (ganti sesuai domain aplikasi Anda â€” URL persisnya juga ditampilkan otomatis di halaman pengaturan).
6. Klik **Create** â€” salin **Client ID** dan **Client Secret** ke form di menu Google Drive aplikasi.
7. Buat folder baru di [Google Drive](https://drive.google.com) Anda untuk lampiran SIM-Surat, salin ID folder dari URL-nya (bagian setelah `/folders/`) ke form yang sama.
8. Klik **Hubungkan Akun Google**, login dengan akun Gmail yang didaftarkan sebagai Test user di langkah 3, berikan izin akses. Aktifkan togglenya, **Simpan Pengaturan**, lalu **Uji Koneksi** untuk memastikan semuanya benar.

> âš ï¸ **Penting:** selama status aplikasi di Google Cloud masih **"Testing"**, izin akses akan **kedaluwarsa otomatis setiap 7 hari** â€” perlu hubungkan ulang setiap minggu. Untuk menghilangkan batasan ini, buka **OAuth consent screen** yang sama, klik tombol **PUBLISH APP** untuk mengubah status jadi **"In production"**. Karena aplikasi belum diverifikasi Google, saat login nanti akan muncul peringatan "Google hasn't verified this app" â€” klik **Advanced â†’ Go to [nama app] (unsafe)** untuk lanjut (aman, karena ini aplikasi milik Anda sendiri).

Panduan yang sama juga tersedia langsung di halaman pengaturannya.

### Metode Alternatif: Service Account (Khusus Google Workspace)

Bila instansi Anda sudah punya Google Workspace dan folder tujuan ada di **Shared Drive**, buka bagian "Opsi lanjutan" di halaman Pengaturan Google Drive: buat Service Account lewat **IAM & Admin â†’ Service Accounts**, unduh kunci JSON-nya, bagikan Shared Drive ke email Service Account (field `client_email` di file JSON) dengan akses **Content Manager/Editor**, lalu unggah file JSON tersebut di sana.

### Keamanan Kredensial

File kredensial/token (sangat sensitif â€” siapa pun yang memegangnya bisa mengakses folder Drive yang terhubung) **tidak disimpan sebagai `.json` biasa**, baik untuk metode OAuth (client secret + refresh token) maupun Service Account. Aplikasi membungkusnya dengan "penjaga" PHP dan menyimpannya berekstensi `.php` â€” bila entah bagaimana file ini diakses langsung lewat browser, PHP langsung berhenti tanpa membocorkan isi apa pun. Proteksi ini bekerja di **server manapun yang menjalankan PHP**, tidak seperti proteksi `.htaccess` biasa yang efektivitasnya tergantung konfigurasi hosting (`AllowOverride`). Client secret juga tidak pernah dikirim lewat URL â€” hanya disimpan sementara di session selama proses otorisasi berlangsung.

### Menghemat Penyimpanan Hosting: "Hanya Simpan di Google Drive"

Kalau ruang penyimpanan hosting terbatas, aktifkan toggle **"Hanya simpan di Google Drive"** di halaman pengaturan. Setelah lampiran berhasil ter-upload ke Drive, file fisiknya **otomatis dihapus dari server** â€” hanya link Drive yang disimpan/ditampilkan di halaman detail.

**Jaring pengaman:** bila upload ke Drive **gagal** (jaringan bermasalah, izin dicabut, dsb), file lokal **selalu tetap disimpan** apa adanya â€” opsi ini didesain untuk tidak pernah menyebabkan hilangnya satu-satunya salinan lampiran yang ada.

### Perilaku Bila Gagal

Upload ke Google Drive bersifat **best-effort** â€” bila gagal (jaringan bermasalah, izin dicabut, kuota Drive habis, dsb), penyimpanan surat ke server **tetap berjalan normal tanpa terganggu**. Pesan error terakhir akan tercatat dan ditampilkan di halaman pengaturan untuk membantu diagnosis. Bila muncul error `invalid_grant`, biasanya artinya izin akses sudah dicabut â€” hubungkan ulang akun Google lewat tombol "Hubungkan Akun Google".

> Catatan: file yang sudah ada di server **sebelum** fitur ini diaktifkan tidak otomatis ikut dicadangkan â€” hanya berlaku untuk upload baru sejak diaktifkan.

## 8. Troubleshooting: "Anda tidak memiliki akses ke halaman ini"

Pesan ini muncul jika kolom `admin` pada akun Anda di tabel `tbl_user` **tidak bernilai `1`**. Halaman **Profil Instansi**, **Manajemen User**, **Pengaturan Kertas**, dan **Backup & Restore** memang dikunci khusus untuk akun dengan `admin = 1`.

**Cara memperbaiki** (jalankan di phpMyAdmin / klien MySQL, ganti `username_anda` sesuai akun Anda):
```sql
UPDATE tbl_user SET admin = 1 WHERE username = 'username_anda';
```
Setelah itu, **logout lalu login ulang** agar sesi level ter-update.

### Tampilan berantakan / ikon hilang / grafik kosong / konfirmasi hapus tidak muncul cantik

Ini biasanya terjadi karena jaringan Anda (umum di jaringan pemerintah/intranet) **memblokir akses ke CDN eksternal**. Aplikasi ini memuat beberapa library dari CDN publik:

| Library | Sumber | Sudah di-host lokal? |
|---|---|---|
| SweetAlert2 (konfirmasi hapus) | ~~cdnjs.cloudflare.com~~ | âœ… Sejak v1.7.1 |
| Chart.js (grafik dashboard) | ~~cdnjs.cloudflare.com~~ | âœ… Sejak v1.14.3 |
| Tailwind CSS (semua styling) | ~~cdn.tailwindcss.com~~ | âœ… Sejak v1.16.3 (build production, lihat bagian 19) |
| Font Awesome (semua ikon) | cdnjs.cloudflare.com | âŒ Masih CDN |
| Google Fonts (font "Inter") | fonts.googleapis.com | âŒ Masih CDN |

**Gejala kalau salah satu di atas diblokir jaringan Anda:**
- Font Awesome diblokir â†’ ikon-ikon hilang, muncul sebagai kotak kosong.
- Google Fonts diblokir â†’ font berubah ke font default browser (tidak fatal, hanya beda tampilan).

Kalau mengalami salah satu gejala di atas, beri tahu â€” bisa di-host lokal juga seperti SweetAlert2, Chart.js, dan Tailwind CSS (file-nya disimpan langsung di dalam aplikasi, tidak lagi butuh koneksi internet ke CDN publik sama sekali).

### Tampilan tidak berubah setelah update (padahal file sudah di-upload)

Ada beberapa lapisan cache yang bisa berperan: cache Service Worker (PWA), cache browser biasa, dan **cache di level hosting** â€” banyak shared hosting (terutama berbasis LiteSpeed/cPanel, umum dipakai instansi pemerintah) otomatis mengaktifkan *browser caching* agresif untuk file CSS/JS lewat konfigurasi bawaan mereka, kadang sampai `max-age` 1 tahun.

Sejak **v1.16.6**, ini sudah diatasi permanen lewat **cache busting**: setiap file CSS/JS lokal dimuat dengan "stempel versi" di URL-nya (`style.css?v=1.16.6`, dihasilkan otomatis oleh fungsi `assetUrl()`). Begitu `VERSION` naik di rilis berikutnya, URL-nya otomatis berubah â€” cache di lapisan **manapun** (Service Worker, browser, maupun hosting) dipaksa mengambil file baru seketika, tanpa perlu hard refresh maupun menunggu revalidasi.

Kalau tampilan masih terasa "lama"/tidak sesuai setelah upload file baru:

1. **Hard refresh** â€” tekan `Ctrl+Shift+R` (Windows/Linux) atau `Cmd+Shift+R` (Mac) sekali di halaman aplikasi.
2. Kalau masih belum berubah, hapus **data situs** (site data / storage) untuk domain aplikasi ini lewat pengaturan browser, lalu buka ulang.
3. Untuk PWA yang sudah di-*install* ke layar HP: uninstall lalu install ulang dari browser.
4. **Pastikan file benar-benar ter-upload** â€” kalau tampilan halaman tertentu terlihat "berantakan/numpuk tanpa gaya" (khususnya halaman Login), kemungkinan besar file tersebut masih versi lama yang belum diganti. Cara paling aman kalau ragu file mana saja yang perlu diupdate: **upload ulang SELURUH isi ZIP terbaru** (timpa semua file yang ada), daripada mencoba melacak satu per satu file yang disebutkan di tiap update.

## 9. Pengaturan Role

Menu **Pengaturan Role** (khusus Admin) mengatur modul apa saja yang boleh diakses oleh tiap role â€” **Staf** dan **Kepala Instansi**. Role **Admin selalu akses penuh** ke semua menu dan tidak bisa dibatasi lewat halaman ini (mencegah admin terkunci dari aplikasinya sendiri).

**3 role yang tersedia** (ditentukan dari nilai kolom `admin` pada `tbl_user`, TIDAK ada kolom baru yang ditambahkan ke tabel tersebut karena dipakai bersama aplikasi lain):

| Nilai `admin` | Role | Akses |
|---|---|---|
| `1` | **Admin** | Penuh ke semua menu, tidak bisa dibatasi |
| `2` | **Kepala Instansi** | Bisa diatur per modul lewat Pengaturan Role (default: lihat Surat Masuk/Keluar/SPPD, Disposisi, Laporan â€” tanpa Scan QR & Klasifikasi) |
| lainnya (`0`, `3`, dst) | **Staf** | Bisa diatur per modul lewat Pengaturan Role (default: akses penuh ke semua modul operasional, sama seperti sebelum fitur ini ada) |

**Cara menjadikan akun sebagai Kepala Instansi**: menu **Manajemen User** â†’ Edit akun yang dituju â†’ pilih Level **Kepala Instansi**.

**Modul yang bisa diatur**: Surat Masuk, Surat Keluar, Surat Keluar SPPD, Disposisi, Scan QR Disposisi, Laporan, Klasifikasi Surat, Tanda Tangan Elektronik pribadi, dan Riwayat Versi. Modul sensitif (Backup, Manajemen User, Profil Instansi, serta halaman Pengaturan Admin termasuk Pengaturan TTE dan Skip Otomatis) tetap terkunci khusus Admin. Untuk database yang sudah berjalan, jalankan migrasi `sql/migrations/v1.31.0_role_modul_tambahan.sql`.

Setiap kali pengaturan disimpan, perubahan **langsung berlaku** â€” menu di sidebar otomatis menyesuaikan (tersembunyi bila tidak diizinkan), dan halaman modul yang dikunci akan menolak akses meski dibuka langsung lewat URL.

> Catatan: pengaturan ini bekerja di **level modul** (boleh akses modul atau tidak), belum granular sampai level aksi (mis. boleh lihat tapi tidak boleh hapus). Untuk kontrol yang lebih detail, bisa dikembangkan lebih lanjut sesuai kebutuhan.

## 10. Log Aktivitas

Menu **Log Aktivitas** (khusus Admin) mencatat otomatis setiap kali user mengakses sebuah modul â€” nama & username, **alamat IP**, **modul** yang diakses, URL lengkap, dan waktunya. Pencatatan berjalan otomatis untuk semua modul yang terdaftar di Pengaturan Role (lihat bagian 9) â€” tidak perlu konfigurasi tambahan apa pun.

- **Toggle Aktif/Nonaktif**: matikan pencatatan kapan saja lewat toggle di bagian atas halaman â€” tersimpan otomatis begitu diklik. Catatan lama tidak ikut terhapus saat dinonaktifkan, hanya pencatatan baru yang berhenti.
- **Filter**: cari berdasarkan username/nama/IP, atau saring per modul.
- **Hapus**: satu catatan, seluruh log lebih lama dari 30 hari (housekeeping cepat), atau hapus semua sekaligus.
- Alamat IP diambil dari `REMOTE_ADDR` (nilai yang dikirim server, tidak bisa dipalsukan klien) â€” bukan header seperti `X-Forwarded-For` yang bisa dipalsukan bebas tanpa reverse proxy tepercaya.

> Catatan: pencatatan log bersifat *best-effort* â€” bila tabelnya belum ter-migrasi atau terjadi error saat mencatat, aplikasi tetap berjalan normal (log yang gagal dicatat cukup dilewati, tidak menghentikan proses apa pun).

## 11. Riwayat Versi

Menu **Riwayat Versi** (bisa diakses **semua user**) menampilkan isi `CHANGELOG.md` langsung di dalam aplikasi â€” tidak perlu membuka file secara manual untuk melihat apa saja yang berubah di tiap update. Versi aplikasi yang terpasang saat ini ditampilkan jelas di bagian atas halaman, dan teks "SIM-Surat v{versi}" di footer sidebar bisa langsung diklik menuju halaman ini.

## 12. Backup & Restore Database

Menu **Backup & Restore** (khusus Admin) memungkinkan:

- **Buat Backup** â€” mengekspor seluruh struktur & data database aktif menjadi satu file `.sql`, disimpan di folder `backups/` di server dan bisa diunduh kapan saja.
- **Restore dari file tersimpan di server** â€” pilih salah satu file dari riwayat backup, lalu klik tombol restore (ada konfirmasi karena akan menimpa data saat ini).
- **Restore dari file upload** â€” unggah file `.sql` dari komputer Anda (hasil backup aplikasi ini, atau dump lain yang kompatibel) untuk di-restore.
- **Backup pengaman otomatis** â€” setiap kali proses restore dijalankan, aplikasi otomatis membuat backup kondisi *sebelum* restore (nama file diawali `auto_sebelum_restore_`), sehingga Anda tetap bisa kembali ke data sebelumnya jika restore ternyata keliru.
- **Unduh & Hapus** â€” setiap file di riwayat backup bisa diunduh atau dihapus dari server.

**Keamanan:**
- Folder `backups/` dilindungi `.htaccess` (`Require all denied` / `Deny from all`) sehingga file backup **tidak bisa diakses langsung lewat URL** â€” hanya bisa diunduh lewat `backup/download.php` yang mewajibkan login sebagai admin.
- Proses restore mem-parsing file SQL secara aman (menghormati tanda kutip pada data) sebelum dieksekusi statement per statement, dan melaporkan ringkasan jumlah statement yang berhasil/gagal.
- Nama file dibatasi hanya karakter aman (`[a-zA-Z0-9_\-.]` + akhiran `.sql`) untuk mencegah *path traversal*.

**Catatan untuk hosting bersama (shared hosting):** fitur ini murni PHP + PDO, **tidak** memerlukan akses `shell_exec()` atau binari `mysqldump`, sehingga tetap berfungsi di hosting yang membatasi eksekusi perintah shell.

**Disarankan:** jadwalkan backup manual secara berkala (mis. mingguan) dan unduh file-nya ke penyimpanan terpisah (Google Drive/eksternal), karena file di folder `backups/` tetap berada di server yang sama dengan aplikasi.

## 13. Disposisi Elektronik & Tanda Tangan Digital

### Mengunggah Tanda Tangan Elektronik

Setiap user (Admin maupun Staf) bisa mengunggah gambar tanda tangannya sendiri lewat menu profil (klik nama Anda di pojok kanan atas â†’ **Tanda Tangan Elektronik**). Gunakan file PNG dengan latar transparan untuk hasil terbaik. Tanda tangan ini disimpan di tabel **baru dan terpisah** (`tbl_ttd`) â€” sengaja **tidak** menambah kolom apa pun ke `tbl_user`, karena tabel tersebut dipakai bersama aplikasi lain.

### Menandatangani Disposisi

Dari halaman **cetak disposisi**, user level **Admin** (mis. Kepala Bagian) atau **Kepala Instansi** yang sudah punya tanda tangan tersimpan akan melihat tombol **"Tanda Tangani Elektronik"** â€” keduanya dianggap pejabat berwenang, sedangkan **Staf tidak diizinkan** menandatangani. Setelah diklik dan dikonfirmasi:
- Lembar disposisi otomatis menampilkan **gambar tanda tangan**, nama, NIP, serta keterangan waktu tanda tangan â€” menggantikan kolom tanda tangan kosong.
- Badge **"Sudah TTD Elektronik"** muncul di daftar Disposisi dan di kartu disposisi pada halaman detail Surat Masuk.
- Jika belum punya tanda tangan tersimpan, sistem otomatis mengarahkan ke halaman unggah tanda tangan terlebih dahulu.

**Membatalkan tanda tangan** (bila keliru): tombol **"Batalkan TTD"** tersedia di halaman cetak disposisi yang sudah ditandatangani (khusus Admin & Kepala Instansi) â€” mengembalikan disposisi ke kondisi belum ditandatangani, siap ditandatangani ulang bila perlu.

### Pengaturan TTE Disposisi

Admin dapat mengaktifkan atau menonaktifkan tanda tangan elektronik melalui menu **Pengaturan TTE Disposisi**. Saat dinonaktifkan, tanda tangan baru tidak dapat dilakukan; tanda tangan yang sudah tercatat tetap tampil pada lembar disposisi. Untuk database yang sudah berjalan, jalankan migrasi `sql/migrations/v1.29.0_pengaturan_tte.sql` satu kali. Instalasi baru mendapatkan tabel ini dari `sql/database.example.sql`.

> Fitur tanda tangan elektronik ini untuk mempercepat alur kerja internal (paperless).
> Untuk kebutuhan hukum yang mensyaratkan tanda tangan digital tersertifikasi (mis.
> bersertifikat elektronik dari BSrE/PSrE resmi), gunakan tetap tanda tangan basah atau
> integrasikan dengan penyedia sertifikat elektronik resmi sesuai kebutuhan instansi.

## 14. Scan QR Disposisi (Entri Cepat via Mobile)

Menu **Scan QR Disposisi** (bisa diakses semua user) memakai kamera HP untuk memindai QR Code yang tercetak di lembar disposisi/blangko kosong (lihat bagian 4 & "QR Code" di atas), lalu otomatis membuka form **Tambah Disposisi** untuk surat yang bersangkutan â€” tidak perlu mencari manual.

- Tersedia juga **input kode manual** (format `tahun-noagenda`, mis. `2026-94`) bila kamera bermasalah atau QR sulit dipindai.
- **Penting â€” kamera butuh HTTPS**: browser memblokir akses kamera di halaman `http://` biasa (kecuali `localhost`). Bila aplikasi Anda belum pakai HTTPS/SSL, fitur scan kamera tidak akan jalan â€” pakai input manual sebagai alternatif, atau aktifkan SSL (banyak hosting menyediakan gratis via Let's Encrypt).
- Sebagian label tombol bawaan library kamera (mis. "Request Camera Permissions") masih berbahasa Inggris â€” tidak memengaruhi fungsi.

## 15. Laporan & Export PDF

Menu **Laporan** menyediakan rekap data dalam bentuk tabel yang bisa di-preview langsung di layar atau diunduh sebagai file PDF siap cetak.

**Jenis laporan yang tersedia:**
- Surat Masuk
- Surat Keluar
- Surat Keluar SPPD
- Disposisi (menampilkan kolom Sifat & Status, bukan Kode Klasifikasi)
- **Surat Masuk & Isi Disposisi** â€” laporan gabungan, menampilkan perihal surat masuk BESERTA isi disposisinya (dan pejabat yang dituju) dalam satu baris. Hanya surat yang sudah punya disposisi yang muncul; satu surat dengan beberapa disposisi akan tampil sebagai beberapa baris.

**Filter:** Tahun (wajib) dan Bulan (opsional â€” pilih "Semua Bulan" untuk melihat satu tahun penuh).

**Export PDF** menghasilkan file PDF sungguhan (bukan sekadar cetak dari browser) dengan:
- Kop surat resmi (logo & data dari menu Profil Instansi)
- Tabel rapi dengan penomoran urut, kolom teks panjang otomatis terbungkus rapi (tidak tumpang tindih ke kolom sebelah)
- Nomor halaman otomatis untuk laporan yang lebih dari satu halaman
- Blok tanda tangan pejabat (nama & NIP dari Profil Instansi) di akhir laporan
- Total jumlah data yang tercakup dalam laporan

**Teknis:** menggunakan library **FPDF** (murni PHP, tanpa composer) yang sudah disertakan langsung di folder `vendor/fpdf/` â€” tidak perlu instalasi tambahan apa pun, dan tidak memerlukan ekstensi PHP khusus di luar bawaan standar, sehingga kompatibel dengan hampir semua hosting.

> Catatan: nomor agenda yang ditandai **"Lewati Nomor"** (lihat bagian 16) otomatis tidak ikut muncul di laporan Surat Masuk/Keluar/SPPD, konsisten dengan perilaku di halaman daftar surat.

## 16. Lewati Nomor Agenda

Fitur ini berguna kalau ada nomor agenda yang sengaja tidak dipakai di aplikasi (mis. sudah dipakai manual di buku agenda fisik, atau nomor yang salah ketik sudah terlanjur beredar). Tersedia di halaman daftar **Surat Masuk**, **Surat Keluar**, dan **Surat Keluar SPPD** lewat tombol **"Lewati Nomor"**.

**Cara kerja (tanpa tabel/kolom database tambahan):**
- Sistem membuat satu baris penanda untuk setiap nomor agenda yang dilewati pada tabel surat terkait, sehingga setiap nomor tampil tersendiri di riwayat.
- Baris penanda ditandai lewat isi kolom `isi` (persis teks `[DILEWATI]`), sehingga otomatis **tersembunyi** dari daftar surat biasa, dashboard, dan grafik â€” tapi tetap tersimpan di database.
- Muncul di widget **"Riwayat Lewati Nomor Terakhir"** di bawah tabel, lengkap dengan siapa yang melewati, kapan, dan keterangan/alasannya.

**Nomor yang dilewati tetap bisa diedit** kapan saja untuk diisi data surat sungguhan:
- Klik tombol **"Isi"** pada widget riwayat, atau buka halaman **Edit** surat tersebut langsung.
- Form akan menampilkan banner kuning penanda serta field-field yang relevan (No. Surat, Asal Surat/Tujuan, Perihal, Keterangan) dalam keadaan **kosong**, siap diisi data sungguhan.
- Setelah disimpan, baris tersebut otomatis menjadi surat biasa â€” muncul normal di daftar utama dan hilang dari widget riwayat.

**Membatalkan** nomor yang salah dilewati: klik tombol **Hapus** pada baris terkait di widget riwayat â€” nomor tersebut akan kembali tersedia untuk surat berikutnya.

### Skip Otomatis Harian

Menu Admin **Pengaturan Skip Otomatis** mengatur jumlah nomor yang dilewati per hari untuk Surat Keluar dan Surat Keluar SPPD secara terpisah (default **3** untuk masing-masing modul). Jalankan migrasi `sql/migrations/v1.30.0_skip_otomatis.sql` pada database yang sudah berjalan.

Setiap nomor otomatis dicatat sebagai agenda tersendiri. Contohnya, skip tiga nomor menampilkan Agenda #408, #409, dan #410 masing-masing sebagai baris riwayat terpisah.

Fitur ini membutuhkan jadwal cron server harian. Contoh crontab Linux untuk menjalankan pukul 00:05:
```cron
5 0 * * * /usr/bin/php /path/ke/sim-surat/cron/skip_otomatis.php
```
Sesuaikan path PHP dan folder aplikasi dengan server Anda. Skrip hanya bisa dijalankan melalui PHP CLI; pemanggilan lewat web ditolak. Jika dijalankan ulang pada tanggal yang sama, skrip tidak membuat penanda skip tambahan. Riwayat akan menampilkan pelaku sebagai **Sistem**.

## 17. Performa Database (Indeks)

Aplikasi ini sudah dilengkapi **indeks database** pada kolom-kolom yang paling sering dipakai untuk pencarian & pengurutan, supaya tetap cepat walau data sudah ribuan baris:

| Tabel | Indeks | Dipakai untuk |
|---|---|---|
| `tbl_user` | `username` | Login (dijalankan di setiap request) |
| `tbl_surat_masuk` | `(tahun, no_agenda)` | Daftar & urutan surat masuk |
| `tbl_surat_keluar` | `(tahun, no_agenda)` | Daftar & urutan surat keluar |
| `tbl_surat_keluar_sp` | `(tahun, no_agenda)` | Daftar & urutan surat keluar SPPD |
| `tbl_disposisi` | `(status, batas_waktu)` | Dashboard & filter status disposisi |
| `tbl_klasifikasi` | `kode` | Autocomplete & urutan klasifikasi |

**Untuk instalasi baru:** indeks ini sudah otomatis dibuat lewat `sql/database.example.sql`, tidak perlu tindakan tambahan.

**Untuk instalasi yang sudah berjalan** (sudah ada data produksi): jalankan migrasi berikut sekali saja lewat phpMyAdmin:
```
sql/migrations/v1.13.0_index_performa.sql
```
File ini aman dijalankan berkali-kali dan **tidak mengubah data apa pun** â€” hanya menambahkan indeks agar query lebih cepat.

**Kapan perlu menambah indeks lagi ke depannya?** Kalau aplikasi terasa melambat seiring data terus bertambah (puluhan ribu baris), tanda-tanda yang perlu dicek lewat `EXPLAIN` pada query yang lambat:
- `type: ALL` pada hasil `EXPLAIN` berarti *full table scan* (belum pakai indeks) â€” pertanda kolom yang dipakai di `WHERE`/`ORDER BY` butuh indeks baru.
- `Extra: Using filesort` berarti database mengurutkan data secara manual (lebih lambat) â€” biasanya teratasi dengan indeks komposit yang urutan kolomnya cocok dengan `ORDER BY`.

Pencarian teks bebas (kolom "Cari...") memakai `LIKE '%kata%'` yang secara desain **tidak** memanfaatkan indeks biasa (karena ada `%` di depan kata kunci) â€” ini pilihan sadar demi kesederhanaan dan cukup cepat untuk data hingga puluhan ribu baris. Jika ke depannya pencarian terasa lambat pada data yang sangat besar, opsi peningkatan lebih lanjut adalah indeks **FULLTEXT** MySQL/MariaDB (butuh penyesuaian cara pencarian dari substring ke pencarian kata).

## 18. Struktur Folder

```
sim-surat/
â”œâ”€â”€ assets/            # CSS, JS, ikon PWA
â”‚   â””â”€â”€ vendor/        # library pihak ketiga yang di-host lokal (SweetAlert2, Chart.js), anti-blokir CDN
â”œâ”€â”€ auth/              # login, logout
â”œâ”€â”€ backup/            # backup & restore database (khusus admin)
â”œâ”€â”€ backups/           # penyimpanan file .sql hasil backup (dilindungi .htaccess)
â”œâ”€â”€ config/            # koneksi DB & konfigurasi umum
â”œâ”€â”€ disposisi/         # CRUD + cetak disposisi (termasuk cetak blangko kosong)
â”œâ”€â”€ includes/          # header, sidebar, footer, fungsi bantu, auth
â”œâ”€â”€ instansi/          # profil/kop surat
â”œâ”€â”€ laporan/           # laporan & export PDF
â”œâ”€â”€ klasifikasi/       # master klasifikasi surat
â”œâ”€â”€ pengaturan/        # pengaturan kertas (margin cetak), Google Drive, Role, & Log Aktivitas
â”œâ”€â”€ scan/              # scan QR disposisi (entri cepat via mobile)
â”œâ”€â”€ storage/gdrive/    # kredensial Google Drive (dilindungi, jangan diakses langsung)
â”œâ”€â”€ sql/database.example.sql   # skema + data awal (instalasi baru)
â”œâ”€â”€ sql/migrations/    # file migrasi untuk instalasi yang sudah berjalan
â”œâ”€â”€ cron/              # skrip PHP CLI untuk pekerjaan terjadwal server
â”œâ”€â”€ surat_masuk/       # CRUD surat masuk
â”œâ”€â”€ surat_keluar/      # CRUD surat keluar
â”œâ”€â”€ surat_keluar_sp/   # CRUD surat keluar SPPD
â”œâ”€â”€ users/             # manajemen user
â”œâ”€â”€ vendor/fpdf/       # library FPDF untuk export PDF (murni PHP, tanpa composer)
â”œâ”€â”€ vendor/phpqrcode/  # library QR Code untuk cetak disposisi (murni PHP, tanpa composer)
â”œâ”€â”€ uploads/           # file lampiran, logo, & tanda tangan elektronik (writable)
â”œâ”€â”€ manifest.json      # konfigurasi PWA
â”œâ”€â”€ sw.js              # service worker (offline dasar)
â”œâ”€â”€ VERSION            # nomor versi aplikasi saat ini
â”œâ”€â”€ CHANGELOG.md       # riwayat perubahan tiap versi
â”œâ”€â”€ tailwind.config.js # konfigurasi build CSS (lihat bagian 19)
â”œâ”€â”€ tailwind.input.css # file input untuk build CSS
â”œâ”€â”€ package.json       # tooling development (npm), TIDAK dibutuhkan saat runtime
â””â”€â”€ index.php          # dashboard
```

## 19. Build Tailwind CSS (Development)

> âš ï¸ **Wajib dibaca sebelum menambah halaman atau fitur baru.**

Sejak v1.16.3, styling memakai **Tailwind CSS hasil build production** (`assets/css/tailwind.min.css`, file statis ~24 KB) â€” bukan lagi Play CDN yang meng-compile class secara live di browser. Konsekuensinya:

**Setiap kali menambah file `.php`/`.js` baru yang memakai class Tailwind yang BELUM PERNAH dipakai di file manapun sebelumnya, file CSS ini wajib di-build ulang** â€” kalau tidak, class barunya tidak akan bergaya sama sekali (tidak error, cuma diam tanpa efek visual).

**Cara build ulang** (butuh [Node.js](https://nodejs.org/) terpasang di komputer development â€” **tidak dibutuhkan** oleh server produksi saat aplikasi berjalan, ini murni langkah development sebelum upload):
```bash
npm install
npm run build:css
```
Atau langsung tanpa install lebih dulu:
```bash
npx tailwindcss@3 -c tailwind.config.js -i tailwind.input.css -o assets/css/tailwind.min.css --minify
```

Setelah build selesai, upload ulang file `assets/css/tailwind.min.css` yang baru ke server.

**Kapan TIDAK perlu build ulang:** kalau perubahan Anda hanya memakai kombinasi class Tailwind yang sudah pernah dipakai di halaman lain (kasus paling umum), CSS yang sudah ada otomatis mencakupnya â€” cek dulu dengan `grep` nama class di `assets/css/tailwind.min.css` sebelum repot build ulang.

**Warna tema** (lihat bagian 5) tidak terpengaruh sama sekali oleh proses build ini â€” warna brand memakai CSS variable (`var(--brand-600)` dst) yang didefinisikan terpisah di `assets/css/style.css`, bukan hasil compile Tailwind, jadi tetap bisa berubah dinamis per pilihan user tanpa perlu build ulang apa pun.

## 20. Catatan Keamanan

- Semua query menggunakan **prepared statements (PDO)** â€” aman dari SQL Injection
- Password di-hash dengan `password_hash()` (bcrypt)
- Proteksi CSRF token pada seluruh form yang mengubah data
- Setiap halaman modul memerlukan login (`requireLogin()`), dan beberapa (Users, Profil Instansi, Backup & Restore) memerlukan level **Admin**
- Folder `backups/` tidak bisa diakses langsung lewat URL (lihat bagian 12)
- Perihal surat (`isi`) tidak boleh berisi **persis** teks `[DILEWATI]` â€” nilai ini dicadangkan sebagai penanda internal fitur "Lewati Nomor" (lihat bagian 16). Dalam praktiknya kombinasi ini sangat tidak mungkin muncul secara alami di perihal surat sungguhan.

## 21. Pengembangan Lanjutan (opsional)

Beberapa hal yang bisa ditambahkan sesuai kebutuhan instansi:
- Export laporan ke Excel/PDF per periode
- Approval berjenjang pada disposisi
- Notifikasi email/WhatsApp saat mendekati batas waktu disposisi
- Log aktivitas (audit trail) per user
- Backup terjadwal otomatis (cron job) yang mengirim salinan ke penyimpanan eksternal


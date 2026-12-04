# Changelog

Seluruh perubahan penting pada proyek **SI TALA (Sistem Informasi Tata Kelola Kerja Sama — RSD Sidawangi)** dicatat dalam berkas ini menggunakan format [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/) dan [Semantic Versioning](https://semver.org/).

## [v1.1.6] - 2026-12-04

### Fixed
- **Overflow Nama File Panjang pada Detail MoU (`show.blade.php`):** Menambahkan pembatas `min-w-0`, `flex-1`, `break-all`, `break-words`, dan `whitespace-nowrap` pada tata letak CSS Grid/Flexbox di bagian **Penyimpanan Berkas Digital Terpusat**, tab **PKS Turunan**, serta kartu **Naskah Final** (`resources/views/agreements/process/show.blade.php`), dan mengompilasi ulang aset produksi Vite (`public/build/`) agar nama berkas panjang terbungkus rapi dan tidak mendorong tombol **Pratinjau PDF** dan **Unduh** keluar area kartu.

## [v1.1.5] - 2026-12-02

### Changed
- **Standarisasi Kepanjangan Nama Aplikasi:** Mengganti seluruh penulisan kepanjangan `Sistem Informasi Tindak Lanjut Kerja Sama` menjadi **Sistem Informasi Tata Kelola Kerja Sama** pada tampilan web (`layouts/app.blade.php`, `auth/login.blade.php`, `dashboard.blade.php`), footer laporan PDF (`reports/pdf.blade.php`), serta dokumentasi proyek (`prd.md`, `implementation_plan.md`, `docs/AUDIT_AND_REMEDIATION_WAVE_1..4.md`).

## [v1.1.4] - 2026-12-02

### Changed
- **Penerima Notifikasi Perpindahan Tahap:** Menyesuaikan `AgreementStageService` (inisiasi MoU, lanjut tahap, pengembalian tahap, dan penyelesaian TTD resmi) agar pengguna pelaku aksi tidak lagi dikecualikan dan tetap menerima notifikasi bersama seluruh staf lain pada peran tujuan.

## [v1.1.3] - 2026-12-01

### Changed
- **Standarisasi Teks & Tautan Login Notifikasi:** Menambahkan `NotificationService::appDisplayHost()` dan `NotificationService::loginActionText()` serta menerapkannya ke seluruh pesan notifikasi (`SendWeeklyDigestCommand`, `CheckAgreementExpiryCommand`, `AgreementStageService::dispatchStageNotification`, dan `ProfileController::testChannel`) agar seragam mencantumkan ajakan login ke `Aplikasi SITALA di sitala.okiwinarto.com` dan tidak pernah menampilkan `http://localhost:8000`.

### Fixed
- **Pembersihan Redaksi Notifikasi:** Memperbaiki sisa label `RSUD` menjadi `RSD Sidawangi` serta menghapus tanda asterisk markdown mentah pada notifikasi batas sanggah *auto-renewal* di `CheckAgreementExpiryCommand` dan catatan tahap selesai di `AgreementStageService`.

## [v1.1.2] - 2026-12-01

### Added
- **Favicon Kustom SI TALA:** Penambahan paket ikon tab browser bertema teal-dokumen (`public/favicon.svg`, `public/favicon-32x32.png`, `public/apple-touch-icon.png`, dan `public/favicon.ico`) serta tag `<link rel="icon">` dan `meta[name="theme-color"]` pada seluruh tata letak halaman (`layouts/app.blade.php`, `layouts/guest.blade.php`, `portal/expired.blade.php`, dan `portal/mitra_upload.blade.php`).

## [v1.1.1] - 2026-11-30

### Fixed
- **Migrasi MySQL/MariaDB (`SQLSTATE[HY000] 1553`):** Menangani urutan pelepasan *foreign key* `agreement_id` sebelum mengubah index `reminders_unique_check` menjadi *unique index* pada `database/migrations/2026_11_26_000001_wave2_integrity_and_indexes.php`, serta menambahkan guard `Schema::hasIndex()` agar retry migrasi berjalan idempoten.

### Changed
- **Panduan Deploy Hostinger (`proc_open`):** Memperbarui `docs/HOSTINGER_SUBDOMAIN_DEPLOYMENT.md` agar menggunakan `composer install ... --no-scripts` + `php artisan package:discover --ansi` dan menjadwalkan perintah `tala:check-expiry` serta `tala:send-weekly-digest` langsung di Cron Jobs hPanel tanpa bergantung pada `proc_open`.

## [v1.1.0] - 2026-11-30

### Added
- **Penomoran Resmi Ganda MoU:** Dukungan pencatatan nomor resmi MoU pihak mitra (`partner_official_no`) berdampingan dengan nomor resmi RSD Sidawangi (`official_no`) pada form proses, detail MoU, pratinjau/ekspor laporan (Excel & PDF), serta panduan format impor spreadsheet.
- **Antrean Notifikasi Asinkron & Notifikasi Perpindahan Tahap:** Penambahan `SendNotificationJob` (`app/Jobs/SendNotificationJob.php`) dan `AgreementStageService::dispatchStageNotification()` untuk pengiriman notifikasi Email, Telegram, dan WhatsApp melalui antrean database serta pemberitahuan otomatis saat MoU berpindah tahap.
- **Middleware Status Akun Aktif:** Penambahan `EnsureUserIsActive` (`app/Http/Middleware/EnsureUserIsActive.php`) untuk memblokir akses pengguna yang dinonaktifkan secara langsung.
- **Migrasi Skema & Integritas Basis Data:** Penambahan migrasi `partner_official_no`, perubahan kolom `partners.category` menjadi string, serta migrasi indeks performa, keunikan `reminder_logs`, dan foreign key `nullOnDelete()` (`2026_11_26_000001_wave2_integrity_and_indexes.php`).
- **Cakupan Pengujian & Dokumentasi Audit:** Penambahan unit test (`tests/Unit/AgreementModelTest.php`), pengujian fitur gelombang 1–3 (`SecurityWave1Test`, `WorkflowWave2Test`, `JobsImportReportWave3Test`, `AgreementRenewalFlowTest`, `FinalSignedDocumentTest`), dokumentasi audit `docs/AUDIT_AND_REMEDIATION_WAVE_1.md` s.d. `WAVE_4.md`, serta panduan deployment `docs/HOSTINGER_SUBDOMAIN_DEPLOYMENT.md`.

### Changed
- **Standarisasi Penamaan Institusi:** Penyeragaman seluruh label dan teks dari `RSUD Sidawangi` menjadi `RSD Sidawangi` di antarmuka Blade, seeder, laporan PDF/Excel, dan dokumentasi.
- **Responsivitas Antarmuka Mobile:** Peningkatan tata letak mobile untuk navigasi sidebar (`resources/views/layouts/app.blade.php`) dan papan Kanban alur MoU (`resources/views/agreements/process/index.blade.php`).
- **Kategori Template Persyaratan:** Penambahan tab dan penghitung kategori `lainnya` pada `RequirementTemplateController` dan `resources/views/templates/index.blade.php`.
- **Kesiapan Deploy Shared Hosting:** Penyesuaian `.gitignore` agar hasil build produksi Vite (`public/build/`) ikut tersinkronisasi ke Git untuk memudahkan deployment di Hostinger tanpa perlu build Node.js di server, sementara skrip lokal dan berkas sensitif tetap dikecualikan.

### Fixed
- **Impor Massal Excel/CSV:** Normalisasi kategori mitra saat impor, dukungan parsing serial date Excel dan format tanggal Indonesia (`d/m/Y`, `d-m-Y`, `Y-m-d`) via `parseSpreadsheetDate()`, auto-deteksi delimiter CSV, validasi duplikat `official_no`, dan penonaktifan evaluasi formula spreadsheet.
- **Integritas State Machine & Relasi MoU:** Penambahan guard `status === 'proses'`, penutupan bypass Gate Tahap 5, penguncian transaksi (`lockForUpdate()`), perbaikan relasi `Agreement::signedDocument()`, logika `reopenAgreement()`, `expiryStatus()`, serta perbaikan scoping peran & kueri `DashboardController`.
- **UI/UX & Portal Mitra:** Penampilan global error validasi `$errors->any()` di `layouts/app.blade.php`, penghapusan pembuatan token otomatis saat `GET` di `show.blade.php`, dan penghapusan metadata MoU pada halaman tautan kedaluwarsa (`portal/expired.blade.php`).

### Security
- **Patch Dependensi & Kompatibilitas PHP 8.3+:** Pembaruan `laravel/framework` (`v13.44.1`) dan paket `symfony/*` (`v7.4.24`–`v7.4.25`) beserta penguncian `config.platform.php` ke `8.3.0` di `composer.json` agar seluruh advisori keamanan teratasi dan kompatibel penuh dengan PHP 8.3/8.4 di Hostinger.
- **Penguncian RBAC & IDOR:** Penerapan `AgreementPolicy` per-tahap, pembatasan akses `unit`/`pic` sesuai `department_id` di MoU & laporan, proteksi rute admin (`/logs/*`, `/settings`, manajemen mitra/user), serta audit log unduhan PKS.
- **Proteksi Integrasi & Konfigurasi:** Mitigasi SSRF pada URL WhatsApp Gateway, enkripsi token API Telegram/WhatsApp di basis data (`Crypt::encryptString()`), konfigurasi `TRUSTED_PROXIES`, pembatasan rate-limit login & portal mitra, dan penonaktifan `serve` langsung pada disk privat `local`.
- **Mitigasi XSS, Injection, & Kebocoran Data:** Penggantian interpolasi JS mentah dengan `@js(...)` dan atribut `data-*`, penyembunyian kredensial demo di luar environment `local`, sanitasi Formula Injection pada ekspor Excel (`sanitizeExcelValue()`), serta penonaktifan `isRemoteEnabled` pada DomPDF.

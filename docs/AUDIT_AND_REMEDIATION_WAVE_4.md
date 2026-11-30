# Dokumentasi Audit & Perbaikan UI/UX, Hygiene & Ringkasan Akhir — Gelombang 4

**Aplikasi:** SI TALA (Sistem Informasi Tindak Lanjut Kerja Sama — RSD Sidawangi)  
**Tanggal Eksekusi:** 26 November 2026  
**Status:** Seluruh Gelombang (1–4) Selesai  

---

## 1. Fokus & Ruang Lingkup Gelombang 4

**Gelombang 4** menyempurnakan aspek antarmuka pengguna (UI/UX), mencegah efek samping basis data di dalam template Blade, menutup kebocoran metadata portal kedaluwarsa, merapikan konfigurasi & kebersihan repositori, serta mengisi kekosongan unit test.

---

## 2. Daftar Temuan & Perbaikan Gelombang 4

| ID | Temuan | Tingkat | Status | Ringkasan Perbaikan |
| :--- | :--- | :---: | :---: | :--- |
| **UI-04** | Error validasi `$errors->any()` tidak tampil di 26 dari 29 halaman | High | **Selesai** | Menambahkan blok alert `$errors->any()` global pada `layouts/app.blade.php` sehingga semua form & modal menampilkan daftar error validasi. |
| **UI-05** | Side-effect write DB `getOrCreateGuestUploadToken()` di Blade `GET` & bug `$partner->phone` | Medium | **Selesai** | Membungkus box Magic Link dalam `@can('manageMagicLink', $agreement)`, menghapus panggilan `getOrCreateGuestUploadToken()` dari Blade (diganti tombol buat tautan eksplisit), serta memperbaiki `$agreement->partner?->pic_phone`. |
| **UI-06** | Halaman tautan kedaluwarsa (`portal/expired.blade.php`) membocorkan metadata MoU | Medium | **Selesai** | Menghapus detail nama mitra, judul MoU, nomor resmi, dan unit dari halaman `expired.blade.php`. |
| **UI-07** | Kartu PIC menampilkan `creator->name`, modal Complete meng-hardcode durasi `24`, & tab template `lainnya` hilang | Medium | **Selesai** | Menampilkan `$agreement->pic?->name` dengan fallback `creator`, menyeleksi durasi sesuai `$agreement->planned_duration_months` (termasuk opsi 48 bulan), dan menambahkan tab & counter kategori `lainnya` di `RequirementTemplateController` & `templates/index.blade.php`. |
| **UI-08** | Missing `rel="noopener noreferrer"`, missing `aria-label`, & path hardcode `/notifications/...` | Low | **Selesai** | Menambahkan `rel="noopener noreferrer"` pada seluruh link `target="_blank"`, `aria-label` pada toggle sidebar & lonceng notifikasi, serta `{{ url('/notifications') }}/...` di `layouts/app.blade.php`. |
| **HYG-01..04** | `'serve' => true` pada disk privat, `/storage/app/private/pks/*` tidak di-ignore, `.env.example` kurang variabel, & duplikat `dompdf/dompdf` | Medium/Low | **Selesai** | Menyetel `'serve' => false` pada disk `local` di `config/filesystems.php`, memperbarui `.gitignore`, melengkapi `.env.example`, dan menghapus duplikat `dompdf/dompdf` di `require-dev` `composer.json`. |
| **TST-01** | `tests/Unit/` kosong (tidak ada unit test model/helper) | Medium | **Selesai** | Menambahkan `tests/Unit/AgreementModelTest.php` yang menguji `daysInCurrentStage()`, `isStalled()`, `expiryStatus()`, `noticePeriodDate()`, `parseSpreadsheetDate()`, dan `sanitizeExcelValue()`. |

---

## 3. Rincian Perubahan File Gelombang 4

1. **[resources/views/layouts/app.blade.php](file:///c:/laragon/www/sitala/resources/views/layouts/app.blade.php)** — Menambahkan alert global `$errors->any()`, `aria-label`, dan `url('/notifications')`.
2. **[resources/views/agreements/process/show.blade.php](file:///c:/laragon/www/sitala/resources/views/agreements/process/show.blade.php)** — Mengamankan Magic Link box dengan `@can('manageMagicLink', $agreement)`, menghapus side-effect token generation dari `GET`, memperbaiki `pic_phone`, `data-magic-url`, `rel="noopener noreferrer"`, kartu `$agreement->pic`, dan pre-select durasi modal Complete.
3. **[resources/views/portal/expired.blade.php](file:///c:/laragon/www/sitala/resources/views/portal/expired.blade.php)** — Menghapus pemaparan metadata MoU saat tautan kedaluwarsa.
4. **[app/Http/Controllers/RequirementTemplateController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/RequirementTemplateController.php)** & **[resources/views/templates/index.blade.php](file:///c:/laragon/www/sitala/resources/views/templates/index.blade.php)** — Menambahkan kategori `lainnya` pada `$categoryCounts` dan tab navigasi.
5. **[config/filesystems.php](file:///c:/laragon/www/sitala/config/filesystems.php)** — Mengubah `'serve' => false` pada disk privat `local`.
6. **[.gitignore](file:///c:/laragon/www/sitala/.gitignore)** — Menambahkan pengecualian `/storage/app/private/pks/*`, `/chrome_temp`, dan `/manual_screenshots`.
7. **[.env.example](file:///c:/laragon/www/sitala/.env.example)** — Mendokumentasikan `TRUSTED_PROXIES`, `MAIL_TIMEOUT`, `TELEGRAM_BOT_TOKEN`, `WA_GATEWAY_URL`, dan `WA_GATEWAY_API_KEY`.
8. **[composer.json](file:///c:/laragon/www/sitala/composer.json)** — Menghapus entri ganda `dompdf/dompdf` dari `require-dev`.
9. **[tests/Feature/ExternalPartnerPortalTest.php](file:///c:/laragon/www/sitala/tests/Feature/ExternalPartnerPortalTest.php)** & **[tests/Unit/AgreementModelTest.php](file:///c:/laragon/www/sitala/tests/Unit/AgreementModelTest.php)** — Memperbarui uji halaman kedaluwarsa dan menambahkan unit test model & helper.

---

## 4. Ringkasan Induk Seluruh Gelombang (1–4)

| Gelombang | Dokumen | Fokus Utama |
| :---: | :--- | :--- |
| **Gelombang 1** | [AUDIT_AND_REMEDIATION_WAVE_1.md](file:///c:/laragon/www/sitala/docs/AUDIT_AND_REMEDIATION_WAVE_1.md) | RBAC & IDOR lockdown, middleware `EnsureUserIsActive`, `trustProxies` & rate-limit login, mitigasi SSRF & enkripsi API token, perbaikan XSS Blade, dan penyembunyian kredensial demo di produksi. |
| **Gelombang 2** | [AUDIT_AND_REMEDIATION_WAVE_2.md](file:///c:/laragon/www/sitala/docs/AUDIT_AND_REMEDIATION_WAVE_2.md) | Penutupan bypass Gate Tahap 5, guard `status` & `lockForUpdate()`, perbaikan relasi `signedDocument()`, `DashboardController`, `expiryStatus()`, serta migrasi indeks performa & FK `nullOnDelete()`. |
| **Gelombang 3** | [AUDIT_AND_REMEDIATION_WAVE_3.md](file:///c:/laragon/www/sitala/docs/AUDIT_AND_REMEDIATION_WAVE_3.md) | Antrean asinkron `SendNotificationJob`, notifikasi pindah tahap (FR-42), perbaikan `CheckAgreementExpiryCommand` & deduplikasi `ReminderLog`, parser tanggal Excel/CSV import, serta sanitasi Formula Injection Excel & DomPDF. |
| **Gelombang 4** | [AUDIT_AND_REMEDIATION_WAVE_4.md](file:///c:/laragon/www/sitala/docs/AUDIT_AND_REMEDIATION_WAVE_4.md) | Alert validasi global, perbaikan `show.blade.php` & portal kedaluwarsa, tab template `lainnya`, hygiene konfigurasi/`.gitignore`, dan unit test model. |

---

## 5. Checklist Kesiapan Go-Live (RSD Sidawangi)

Sebelum rilis ke server produksi, jalankan langkah berikut secara berurutan:

1. **Perbarui environment `.env` produksi:**
   * Set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, dan `TRUSTED_PROXIES` sesuai IP reverse proxy rumah sakit.
   * Isi kredensial SMTP (`MAIL_*`), `TELEGRAM_BOT_TOKEN`, `WA_GATEWAY_URL`, dan `WA_GATEWAY_API_KEY`.
2. **Jalankan migrasi & cache konfigurasi:**
   ```bash
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
3. **Jalankan seluruh pengujian otomatis:**
   ```bash
   php artisan test
   ```
4. **Aktifkan Queue Worker & Scheduler (via Supervisor / Windows Task Scheduler):**
   ```bash
   php artisan queue:work database --tries=3 --backoff=10 --sleep=3
   php artisan schedule:run
   ```
5. **Pembersihan manual opsional di repo lokal:**
   * Hapus atau pindahkan file skrip utilitas/dokumentasi root (`capture_all_screenshots.ps1`, `generate-*.php`, `SI_TALA_*.docx/.pdf`, `jalankan-sitala.bat`, `stop-sitala.bat`) dari direktori root sebelum melakukan *tag release* produksi.

# Dokumentasi Audit & Perbaikan Keamanan SI TALA — Gelombang 1

**Aplikasi:** SI TALA (Sistem Informasi Tindak Lanjut Kerja Sama — RSD Sidawangi)  
**Tanggal Eksekusi:** 26 November 2026  
**Status:** Gelombang 1 Selesai & Terverifikasi  

---

## 1. Ringkasan Eksekutif Audit (4 Worker)

Audit awal dilaksanakan secara paralel oleh 4 worker spesialis di bawah koordinasi Lead/Orchestrator dan diverifikasi silang langsung ke kode sumber serta `prd.md`:

| Tingkat Keparahan | Jumlah Temuan Unik | Ringkasan Cakupan |
| :--- | :---: | :--- |
| **CRITICAL (P0)** | 7 | Celah RBAC/IDOR menyeluruh, Bypass Gate Tahap 5 & State Machine, Notifikasi sinkron tanpa Queue, Korupsi tanggal impor Excel |
| **HIGH (P1)** | 13 | SSRF WA Gateway, Bypass Rate-Limit Login, XSS Blade, Kredensial demo & API plaintext, Bug `signedDocument()` & Dashboard, Dedup Reminder & Cascade DB |
| **MEDIUM (P2)** | 11 | Error validasi form tidak tampil di UI, Side-effect DB di Blade, Kebocoran metadata magic link, N+1 Query, Formula Evaluation CSV, Celah Test & `.gitignore` |
| **LOW (P3)** | 6 | Dead code, CSRF `GET` pada `markAsRead`, kebersihan root repo, aksesibilitas minor |

**Fokus Gelombang 1 (Security & RBAC Lock-down):** Menutup seluruh celah keamanan P0 dan P1 pada autentikasi, otorisasi peran/departemen, keamanan integrasi eksternal (SSRF & penyimpanan rahasia API), serta injeksi skrip (XSS) pada antarmuka Blade.

---

## 2. Daftar Temuan & Perbaikan Gelombang 1

| ID | Temuan | Tingkat | Status | Ringkasan Perbaikan |
| :--- | :--- | :---: | :---: | :--- |
| **C-01** | Tidak ada otorisasi RBAC & IDOR di alur MoU (`AgreementProcessController`, `AgreementActiveController`) | Critical | **Selesai** | Menambahkan method policy per-tahap di `AgreementPolicy`, menerapkan `$this->authorize()` pada seluruh aksi, dan membatasi query role `unit`/`pic` hanya ke `department_id` miliknya. |
| **C-02** | Tidak ada otorisasi & IDOR pada PKS, Mitra, Evaluasi, dan Laporan (`PksController`, `PartnerController`, `AgreementEvaluationController`, `ReportController`) | Critical | **Selesai** | Membatasi rute penulisan `partners` via middleware `role:`, menambahkan otorisasi `managePks`/`view`/`manageEvaluation`/`deleteEvaluation`, audit log unduh PKS, dan memaksa scoping `department_id` pada `ReportController`. |
| **C-03** | Role `unit` bisa menjalankan Impor Massal Excel & `renew()` MoU unit lain | Critical | **Selesai** | Menambahkan ability `import` & `renew` (`admin,humas` only) di `AgreementPolicy` dan melindungi rute impor dengan `role:admin,humas`. |
| **H-01** | SSRF melalui `whatsapp_gateway_url` tanpa validasi | High | **Selesai** | Validasi `url:https` + pemeriksaan DNS/IP menolak loopback, private range, dan host internal pada `SettingController` maupun `WhatsappChannel`. |
| **H-02** | Akun nonaktif (`is_active = false`) tetap bisa mengakses aplikasi hingga sesi habis | High | **Selesai** | Membuat middleware `EnsureUserIsActive` (`active`) untuk seluruh rute `auth`, serta menghapus `remember_token` & sesi DB di `UserController` saat akun dinonaktifkan. |
| **H-03** | Bypass rate-limit login (`trustProxies(at: '*')`) & portal magic link tanpa throttle + auto-fulfill syarat | High | **Selesai** | Membatasi `trustProxies` lewat `TRUSTED_PROXIES`, menambah rate-limit per-email, memberi `throttle` pada `/portal-mitra/*` dan `/profile/test-channel`, serta menonaktifkan auto-fulfill `is_fulfilled` pada unggahan eksternal (wajib verifikasi Humas). |
| **H-04** | Token API Telegram & WhatsApp tersimpan plaintext di DB dan dicetak ke HTML `value=""` | High | **Selesai** | Enkripsi token dengan `Crypt::encryptString()` saat disimpan, dekripsi di channel dengan fallback legacy, memindahkan env config ke `config/services.php`, dan tidak lagi menampilkan nilai token ke HTML `settings/index.blade.php`. |
| **H-05** | Reflected, Stored, & DOM XSS pada sejumlah Blade view | High | **Selesai** | Mengganti interpolasi string JS mentah dengan `@js(...)`, atribut `data-*`, serta `textContent`/`createElement` di `mitra_upload.blade.php`; memvalidasi whitelist kategori di `RequirementTemplateController`. |
| **H-06** | Kredensial demo & password default `value="password"` tampil di halaman login produksi | High | **Selesai** | Menghapus pre-fill email/password dan membungkus petunjuk password default serta *Quick Demo Switcher* dalam `@if(app()->isLocal())`. |
| **M-02** | Audit log unggahan portal mitra menulis kolom `'properties'` (bukan `'details'`) | Medium | **Selesai** | Mengubah ke `ActivityLog::log('document.external_uploaded', ...)` di `ExternalPartnerPortalController`. |
| **L-01..03** | Rute `/logs/*` & `/settings` belum terbungkus middleware `role:admin`; IDOR redirect `markAsRead`; dead method `uploadDocument()` | Low | **Selesai** | Membungkus `/logs/*` & `/settings` dalam `role:admin`, menambahkan `abort_unless` pada `NotificationController::markAsRead()`, dan menghapus dead method `AgreementProcessController::uploadDocument()`. |

---

## 3. Rincian Perubahan per File

### A. Middleware, Konfigurasi & Autentikasi
1. **[app/Http/Middleware/EnsureUserIsActive.php](file:///c:/laragon/www/sitala/app/Http/Middleware/EnsureUserIsActive.php)** *(Baru)*
   * Memastikan pengguna yang terautentikasi masih berstatus `is_active = true` pada setiap request; jika nonaktif, sesi langsung di-invalidate dan diarahkan ke login (atau JSON `403`).
2. **[bootstrap/app.php](file:///c:/laragon/www/sitala/bootstrap/app.php)**
   * `trustProxies` tidak lagi `'*'` secara permanen, melainkan membaca `TRUSTED_PROXIES` (default `127.0.0.1`).
   * Mendaftarkan alias middleware `'active' => EnsureUserIsActive::class`.
3. **[app/Http/Controllers/AuthController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/AuthController.php)**
   * Menambahkan rate limiter sekunder berbasis email (`login-email:<email>`, maks 10 percobaan/60 detik) di samping kunci `email|ip`.
4. **[app/Http/Controllers/UserController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/UserController.php)**
   * Menambahkan `terminateUserSessions()` saat admin menonaktifkan user lewat `update()` atau `toggleStatus()` untuk menghapus `remember_token` dan baris sesi pada tabel `sessions`.
5. **[config/services.php](file:///c:/laragon/www/sitala/config/services.php)**
   * Menambahkan konfigurasi `services.telegram.bot_token`, `services.whatsapp.gateway_url`, dan `services.whatsapp.api_token`.

### B. Otorisasi, Routing & Scoping Controller
6. **[app/Policies/AgreementPolicy.php](file:///c:/laragon/www/sitala/app/Policies/AgreementPolicy.php)**
   * Menambahkan ability `advance`, `rollback`, `complete`, `cancel`, `reopen`, `toggleRequirement`, `manageMagicLink`, `import`, `renew`, `managePks`, `manageEvaluation`, dan `deleteEvaluation` sesuai matriks RBAC PRD §5.2.
7. **[routes/web.php](file:///c:/laragon/www/sitala/routes/web.php)**
   * Mengaktifkan middleware `['auth', 'active']` pada grup rute terautentikasi.
   * Menambahkan `throttle:20,1` / `throttle:5,1` pada `portal-mitra/*` dan `throttle:5,1` pada `profile.test-channel`.
   * Membatasi rute tulis `partners` ke `role:admin,humas,legal` dan `partners.destroy` ke `role:admin,humas`.
   * Membatasi rute `/agreements/import/spreadsheet*` ke `role:admin,humas`, serta `/logs/*` dan `/settings*` ke `role:admin`.
8. **[app/Http/Controllers/AgreementProcessController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/AgreementProcessController.php)**
   * Menerapkan `AuthorizesRequests` & `$this->authorize(...)` pada `create`, `store`, `show`, `advance`, `rollback`, `complete`, `cancel`, `reopen`, `toggleRequirement`, `storeComment`, `regenerateMagicLink`.
   * Memaksa `department_id` milik user untuk role `unit`/`pic` pada `index()`, `create()`, dan `store()`.
   * Menghapus dead method `uploadDocument()`.
9. **[app/Http/Controllers/AgreementActiveController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/AgreementActiveController.php)**
   * Scoping seluruh KPI dan query tabel pada `index()` untuk role `unit`/`pic`.
   * Mengubah otorisasi `renew()` ke `renew`, serta `importForm()`, `downloadTemplate()`, `importProcess()` ke `import`.
10. **[app/Http/Controllers/PksController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/PksController.php)**
    * Scoping `index()` dan KPI PKS untuk role `unit`/`pic`.
    * Menambahkan otorisasi `managePks` (`store`, `update`, `destroy`) dan `view` (`download`), sanitasi nama file unduhan, serta `ActivityLog::log('pks.downloaded', ...)`.
11. **[app/Http/Controllers/AgreementEvaluationController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/AgreementEvaluationController.php)**
    * Menambahkan otorisasi `manageEvaluation` (`store`) dan `deleteEvaluation` (`destroy`).
12. **[app/Http/Controllers/ReportController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/ReportController.php)**
    * Menambahkan `buildScopedFilters()` yang memaksa `department_id` milik user `unit`/`pic` pada halaman laporan, ekspor Excel, dan ekspor PDF.
13. **[app/Http/Controllers/NotificationController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/NotificationController.php)**
    * Menambahkan `abort_unless((int) $notification->user_id === (int) auth()->id(), 403)` di `markAsRead()`.

### C. SSRF, Enkripsi Secret & Portal Eksternal
14. **[app/Http/Controllers/SettingController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/SettingController.php)** & **[resources/views/settings/index.blade.php](file:///c:/laragon/www/sitala/resources/views/settings/index.blade.php)**
    * Validasi `whatsapp_gateway_url` melalui `isSafeExternalHttpsUrl()`.
    * Mengenkripsi `telegram_bot_token` & `whatsapp_api_token` sebelum disimpan ke DB, mempertahankan nilai lama jika input kosong, dan tidak menampilkan token ke HTML form.
15. **[app/Services/Notification/Channels/WhatsappChannel.php](file:///c:/laragon/www/sitala/app/Services/Notification/Channels/WhatsappChannel.php)** & **[TelegramChannel.php](file:///c:/laragon/www/sitala/app/Services/Notification/Channels/TelegramChannel.php)**
    * Membaca fallback token/URL dari `config('services.*')` (bukan `env()` langsung), mendekripsi token terenkripsi dari DB, memeriksa `isSafeExternalHttpsUrl()` sebelum request HTTP WhatsApp, dan menghindari pemaparan raw HTTP response body.
16. **[app/Http/Controllers/ExternalPartnerPortalController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/ExternalPartnerPortalController.php)**
    * Tidak lagi menyetel `is_fulfilled = true` secara otomatis dari unggahan eksternal; memperbaiki pencatatan `ActivityLog::log(...)`.

### D. Keamanan View Blade & Pengujian
17. **[resources/views/auth/login.blade.php](file:///c:/laragon/www/sitala/resources/views/auth/login.blade.php)** — Menghapus default email/password dan membatasi Quick Demo Switcher hanya untuk `app()->isLocal()`.
18. **[resources/views/portal/mitra_upload.blade.php](file:///c:/laragon/www/sitala/resources/views/portal/mitra_upload.blade.php)** — Mengganti `innerHTML` dengan DOM node `textContent` untuk mencegah DOM XSS nama file.
19. **[app/Http/Controllers/RequirementTemplateController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/RequirementTemplateController.php)** & **[resources/views/templates/index.blade.php](file:///c:/laragon/www/sitala/resources/views/templates/index.blade.php)** — Whitelist `$selectedCategory` dan menggunakan `@js(...)`.
20. **[resources/views/agreements/process/create.blade.php](file:///c:/laragon/www/sitala/resources/views/agreements/process/create.blade.php)**, **[departments/index.blade.php](file:///c:/laragon/www/sitala/resources/views/departments/index.blade.php)**, **[partners/index.blade.php](file:///c:/laragon/www/sitala/resources/views/partners/index.blade.php)**, **[logs/activity.blade.php](file:///c:/laragon/www/sitala/resources/views/logs/activity.blade.php)** — Mengamankan interpolasi Blade-ke-JS dengan `@js(...)` dan `data-confirm-name`.
21. **[tests/Feature/ExternalPartnerPortalTest.php](file:///c:/laragon/www/sitala/tests/Feature/ExternalPartnerPortalTest.php)** & **[tests/Feature/SecurityWave1Test.php](file:///c:/laragon/www/sitala/tests/Feature/SecurityWave1Test.php)** — Penyesuaian asersi verifikasi Humas pada portal mitra serta penambahan test regresi RBAC, IDOR, penonaktifan sesi, SSRF, enkripsi token, dan tampilan login produksi.

---

## 4. Panduan Konfigurasi Produksi (`.env`)

Saat men-deploy ke server produksi RSD Sidawangi, pastikan variabel berikut diatur di `.env`:

```env
APP_ENV=production
APP_DEBUG=false
TRUSTED_PROXIES=127.0.0.1

# Kredensial Kanal Notifikasi (Disarankan via .env)
TELEGRAM_BOT_TOKEN=...
WA_GATEWAY_URL=https://api.fonnte.com/send
WA_GATEWAY_API_KEY=...
```

> **Catatan:** Jika `APP_ENV=production`, *Quick Demo Switcher* pada halaman login otomatis disembunyikan. Pastikan juga untuk mengganti seluruh kata sandi akun bawaan seeder sebelum sistem digunakan secara operasional.

---

## 5. Roadmap Gelombang Berikutnya

* **Gelombang 2 (Workflow & Data Integrity):** Tutup bypass Gate Tahap 5, tambahkan guard `status` & `lockForUpdate()`, perbaiki relasi `Agreement::signedDocument()`, perbaiki `DashboardController` & `reopenAgreement()`, serta buat migrasi indeks + `nullOnDelete()` + unique `reminder_logs`.
* **Gelombang 3 (Async Queue, Scheduler, Import & Report):** Ubah pengiriman notifikasi ke `ShouldQueue` Job, implementasikan notifikasi pindah tahap (FR-42), perbaiki parsing tanggal & validasi Excel import, sanitasi Excel Formula Injection di laporan, dan perbaiki `CheckAgreementExpiryCommand`.
* **Gelombang 4 (UI/UX Polish, Hygiene & Coverage):** Tampilkan `$errors->any()` global di layout, perbaiki tombol WA & tampilan PIC di `show.blade.php`, bersihkan root script/artefak, serta lengkapi unit & feature tests.

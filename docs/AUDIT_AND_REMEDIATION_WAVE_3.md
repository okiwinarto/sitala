# Dokumentasi Audit & Perbaikan Antrean, Scheduler, Impor & Laporan — Gelombang 3

**Aplikasi:** SI TALA (Sistem Informasi Tindak Lanjut Kerja Sama — RSD Sidawangi)  
**Tanggal Eksekusi:** 26 November 2026  
**Status:** Gelombang 3 Selesai & Terverifikasi  

---

## 1. Fokus & Ruang Lingkup Gelombang 3

**Gelombang 3** berfokus pada pemindahan pengiriman notifikasi ke jalur asinkron berbasis antrean (*Database Queue Worker*), implementasi notifikasi perpindahan tahap (PRD FR-42), perbaikan akurasi *scheduler* harian & deduplikasi `ReminderLog`, perbaikan *bulk import* Excel/CSV, serta pengamanan ekspor laporan Excel/PDF.

---

## 2. Daftar Temuan & Perbaikan Gelombang 3

| ID | Temuan | Tingkat | Status | Ringkasan Perbaikan |
| :--- | :--- | :---: | :---: | :--- |
| **INT-01** | Notifikasi dikirim sinkron memblokir HTTP request (tanpa `ShouldQueue`) | Critical | **Selesai** | Membuat `SendNotificationJob implements ShouldQueue` (`$tries = 3`, backoff `[10, 30, 60]`), mengubah `NotificationService::send()` agar kanal eksternal di-dispatch asinkron (`status = 'pending'`) dengan `->afterCommit()`. |
| **INT-02** | Korupsi tanggal impor Excel (serial number & format `DD/MM/YYYY` terbalik menjadi `MM/DD/YYYY`) | Critical | **Selesai** | Menambahkan `AgreementImportService::parseSpreadsheetDate()` untuk mendukung angka serial Excel (`Shared\Date::excelToDateTimeObject`) dan format tanggal Indonesia (`d/m/Y`, `d-m-Y`, `Y-m-d`) secara ketat. |
| **INT-03** | Notifikasi perpindahan tahap (PRD FR-42 / §8.1 #3) belum diimplementasikan | High | **Selesai** | Menambahkan `AgreementStageService::dispatchStageNotification()` via `DB::afterCommit()` saat inisiasi MoU, lanjut tahap, pengembalian tahap, dan penyelesaian TTD resmi. |
| **INT-04** | Deduplikasi `ReminderLog` rusak antar tahap/siklus & abaikan setting admin + lupa role `legal` | High | **Selesai** | Menggunakan `cycle_date` berbasis `end_date` (expiry), `noticeDate` (notice_period), dan `stage_entered_at` (stalled); membaca threshold dari `Setting`; eager-load `partner`; caching user per role; menyertakan `legal` sesuai PRD §8.2; memperluas catch-up `notice_period` hingga `end_date`. |
| **INT-05** | Timeout SMTP tak terbatas (`null`), error handler tanpa `\Throwable`, & status `'sent'` palsu di produksi | High | **Selesai** | Menambahkan `MAIL_TIMEOUT` (default 10 detik) di `config/mail.php`, menangkap `\Throwable` di semua adapter & `NotificationService`, serta membatasi mode simulasi token kosong hanya di `local`/`testing`. |
| **INT-06** | Impor massal tidak cek duplikat `official_no`, gagal CSV titik-koma ber-kutip, evaluasi formula, & tabrakan kode unit | High | **Selesai** | Menonaktifkan `$calculateFormulas = false`, mendeteksi delimiter CSV secara otomatis untuk `fgetcsv()`, memvalidasi duplikasi `official_no` (di DB & dalam file), menghindari tabrakan kode unit 10 karakter, dan menghilangkan scan penuh O(N²) nomor referensi. |
| **INT-07** | Excel Formula Injection di `exportExcel()`, `isRemoteEnabled => true` di DomPDF, & HTTP 500 pada filter tanggal invalid | High | **Selesai** | Menambahkan `AgreementReportService::sanitizeExcelValue()` + `DataType::TYPE_STRING`, mematikan `isRemoteEnabled` DomPDF, mengganti emoji `⚡` di `reports/pdf.blade.php`, dan memvalidasi tanggal di `ReportController`. |

---

## 3. Rincian Perubahan per File

### A. Antrean & Kanal Notifikasi
1. **[app/Jobs/SendNotificationJob.php](file:///c:/laragon/www/sitala/app/Jobs/SendNotificationJob.php)** *(Baru)*
   * Job `ShouldQueue` dengan 3 kali percobaan ulang (`$backoff = [10, 30, 60]`) yang memanggil `NotificationService::deliverLogById()`.
2. **[app/Services/Notification/NotificationService.php](file:///c:/laragon/www/sitala/app/Services/Notification/NotificationService.php)**
   * Kanal `internal` diproses langsung (`sent`), sedangkan `email`, `telegram`, `whatsapp` dicatat sebagai `pending` lalu di-dispatch ke `SendNotificationJob` (kecuali `$sync = true` seperti pada uji coba profil).
   * Menambahkan `deliverLogById()`, `deliverLog()`, dan `executeAdapterSafely()` dengan penangkapan `Throwable`.
3. **[app/Http/Controllers/ProfileController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/ProfileController.php)**
   * Memanggil `$notificationService->send(..., sync: true)` pada `testChannel()` agar admin/staf langsung melihat hasil uji coba kanal di layar profil.
4. **[config/mail.php](file:///c:/laragon/www/sitala/config/mail.php)**
   * Mengatur `'timeout' => (int) env('MAIL_TIMEOUT', 10)`.
5. **[EmailChannel.php](file:///c:/laragon/www/sitala/app/Services/Notification/Channels/EmailChannel.php)**, **[TelegramChannel.php](file:///c:/laragon/www/sitala/app/Services/Notification/Channels/TelegramChannel.php)**, **[WhatsappChannel.php](file:///c:/laragon/www/sitala/app/Services/Notification/Channels/WhatsappChannel.php)**
   * Menangkap `\Throwable` dan membatasi mode simulasi token kosong hanya untuk environment `local`/`testing`.

### B. Notifikasi Tahap & Scheduler
6. **[app/Services/AgreementStageService.php](file:///c:/laragon/www/sitala/app/Services/AgreementStageService.php)**
   * Menambahkan `dispatchStageNotification()` dengan `DB::afterCommit()` di `createAgreement()`, `advanceStage()`, `rollbackStage()`, dan `completeAgreement()`.
7. **[app/Console/Commands/CheckAgreementExpiryCommand.php](file:///c:/laragon/www/sitala/app/Console/Commands/CheckAgreementExpiryCommand.php)**
   * Membaca `reminder_thresholds`, `stalled_warning_threshold_days`, dan `stalled_escalation_threshold_days` dari `Setting`.
   * Men-eager-load `partner`, men-cache koleksi user per peran, menyertakan role `legal`, membedakan notifikasi `is_auto_renewal` saat kedaluwarsa, memperbaiki `cycle_date` per siklus, serta memperluas window *catch-up* `notice_period`.
8. **[app/Console/Commands/SendWeeklyDigestCommand.php](file:///c:/laragon/www/sitala/app/Console/Commands/SendWeeklyDigestCommand.php)**
   * Menambahkan `with('partner')`, membaca threshold tertahan dari `Setting`, dan menggunakan `config('app.url')`.

### C. Impor Massal & Laporan
9. **[app/Services/AgreementImportService.php](file:///c:/laragon/www/sitala/app/Services/AgreementImportService.php)**
   * Menambahkan `parseSpreadsheetDate()` untuk angka serial Excel & `d/m/Y`, menonaktifkan evaluasi formula saat baca Excel, mendeteksi delimiter CSV `;`/`,` untuk `fgetcsv()`, mengecek duplikasi `official_no`, mengamankan pembuatan kode unit fallback, dan mengoptimalkan generator nomor referensi di loop impor.
10. **[app/Services/Report/AgreementReportService.php](file:///c:/laragon/www/sitala/app/Services/Report/AgreementReportService.php)**, **[ReportController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/ReportController.php)**, & **[resources/views/reports/pdf.blade.php](file:///c:/laragon/www/sitala/resources/views/reports/pdf.blade.php)**
    * Menambahkan `sanitizeExcelValue()` dengan `DataType::TYPE_STRING`, validasi tanggal `nullable|date` di `ReportController`, menonaktifkan `isRemoteEnabled` DomPDF, dan mengganti glyph `⚡` dengan `[Auto-Renewal]`.

### D. Pengujian Regresi
11. **[tests/Feature/JobsImportReportWave3Test.php](file:///c:/laragon/www/sitala/tests/Feature/JobsImportReportWave3Test.php)** *(Baru)*
    * Menguji dispatch `SendNotificationJob`, notifikasi pindah tahap, deduplikasi `stalled` per `stage_entered_at` & penerima `legal`, parsing tanggal Indonesia + serial Excel + CSV titik-koma + penolakan duplikat impor, serta sanitasi Formula Injection Excel & validasi tanggal laporan.

---

## 4. Konfigurasi Operasional Queue & Scheduler di Produksi

Pastikan *Database Queue Worker* dan *Laravel Scheduler* dijalankan via Supervisor / Task Scheduler di server produksi:

```bash
# Menjalankan queue worker untuk notifikasi Email, Telegram & WhatsApp
php artisan queue:work database --tries=3 --backoff=10 --sleep=3

# Menjalankan scheduler (cron setiap menit)
php artisan schedule:run
```

---

## 5. Roadmap Gelombang Terakhir (Gelombang 4)

* **Gelombang 4 (UI/UX Polish, Hygiene & Coverage):** Menampilkan `$errors->any()` secara global di `layouts/app.blade.php`, memperbaiki `show.blade.php` (memindahkan side-effect DB `getOrCreateGuestUploadToken()`, memperbaiki `partner->pic_phone`, tampilan `pic->name`, dan directive `@can`), menyembunyikan metadata pada `portal/expired.blade.php`, merapikan `.gitignore` & artefak root, serta melengkapi unit/feature test yang tersisa.

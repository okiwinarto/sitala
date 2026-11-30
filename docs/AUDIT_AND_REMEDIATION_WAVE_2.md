# Dokumentasi Audit & Perbaikan Workflow dan Integritas Data — Gelombang 2

**Aplikasi:** SI TALA (Sistem Informasi Tindak Lanjut Kerja Sama — RSD Sidawangi)  
**Tanggal Eksekusi:** 26 November 2026  
**Status:** Gelombang 2 Selesai & Terverifikasi  

---

## 1. Fokus & Ruang Lingkup Gelombang 2

Setelah keamanan dan RBAC dikunci pada **Gelombang 1**, **Gelombang 2** berfokus pada perbaikan celah *state machine* alur kerja 6 tahap MoU, pencegahan *race condition*, perbaikan relasi model & logika masa berlaku, akurasi *dashboard*, integritas relasional master data, serta migrasi indeks & *foreign key* basis data.

---

## 2. Daftar Temuan & Perbaikan Gelombang 2

| ID | Temuan | Tingkat | Status | Ringkasan Perbaikan |
| :--- | :--- | :---: | :---: | :--- |
| **WF-01** | Bypass Gate Tahap 5 lewat `POST /agreements/{id}/advance` | Critical | **Selesai** | `evaluateGate()` Tahap 5 mengembalikan `can_advance = false` dan `advanceStage()` menolak tahap `>= 5` (wajib lewat `completeAgreement()`). |
| **WF-02** | Transisi tahap tidak memeriksa `status === 'proses'` (MoU `aktif`/`kedaluwarsa` bisa di-rollback; MoU `batal` bisa di-advance) | Critical | **Selesai** | Menambahkan guard `$agreement->status === 'proses'` pada `advanceStage()`, `rollbackStage()`, `completeAgreement()`, serta guard `['batal', 'kedaluwarsa']` pada `cancelAgreement()`. |
| **WF-03** | Relasi `Agreement::signedDocument()` menghasilkan `null` jika ada draf versi >= 2 | High | **Selesai** | Mengganti `->where('category', 'signed_mou')->latestOfMany('version')` menjadi `->ofMany(['version' => 'max', 'id' => 'max'], fn ($q) => $q->where('category', 'signed_mou'))`. |
| **WF-04** | `DashboardController` memakai label tahap usang, filter Humas/Legal tertukar, KPI tidak di-scope untuk `unit`, loop 12 query | High | **Selesai** | Menggunakan `Agreement::stageNames()`, memperbaiki antrean peran (`legal`: 3–4, `humas`: 1,2,5), men-scope seluruh metrik `unit`/`pic`, mengganti loop 12 query menjadi 1 query proyeksi, dan menfilter `$stalledCount` ke tahap `1..5`. |
| **WF-05** | `reopenAgreement()` pada MoU Tahap 6 `batal` menciptakan state ilegal `(stage=6, status=proses)` & tidak sinkron dengan induk | High | **Selesai** | Memulihkan status ke `aktif`/`kedaluwarsa` jika `stage === '6'`, serta mengunci & memvalidasi MoU induk jika membuka kembali usulan perpanjangan. |
| **WF-06** | Tidak ada `lockForUpdate()` saat transisi tahap/renewal, hardcoded `version = 1`, & duplikasi versi dokumen | High | **Selesai** | Menambahkan `lockForUpdate()` di dalam `DB::transaction()` pada seluruh transisi `AgreementStageService` & unggah dokumen, menghitung versi dari `withTrashed()->max('version') + 1`, dan membersihkan file yatim saat transaksi gagal. |
| **WF-07** | `expiryStatus()` mengabaikan `kedaluwarsa`; `cancelAgreement()` off-by-one dengan `isPast()`; `daysInCurrentStage()` terpotong jam | High | **Selesai** | Menambahkan cabang `status === 'kedaluwarsa'` pada `expiryStatus()`, memakai `lt(Carbon::today())` pada `cancelAgreement()`, dan memakai perbandingan `startOfDay()` pada `daysInCurrentStage()`. |
| **WF-08** | `createRenewalAgreement()` tidak memeriksa status/tahap asal & melewatkan `pic_user_id`/`starkes_contract_type` | Medium | **Selesai** | Mewajibkan `$original->stage === '6'` dan `status IN ['aktif', 'kedaluwarsa']`, serta menyalin `pic_user_id` dan `starkes_contract_type`. |
| **WF-09** | `detectDuplicate()` hanya mencocokkan substring satu arah & wildcard `LIKE` tidak di-escape | Medium | **Selesai** | Memprioritaskan kesamaan judul dua arah (`str_contains`) dengan fallback ke MoU aktif/proses mitra terkait; meng-escape wildcard `LIKE` pada `generateReferenceNo()`. |
| **WF-10** | Ketidakcocokan tab & KPI `AgreementActiveController`, durasi `complete()`, validasi soft-delete, nonaktif unit & penggantian file PKS | Medium | **Selesai** | Menyelaraskan tab `all` vs `expired`, menyamakan durasi `1..120`, validasi `whereNull('deleted_at')`, menambahkan `boolean('is_active')` & cek `users`/`pks`/`withTrashed()` di `DepartmentController`, `withTrashed()` di `PartnerController`, serta penggantian file PKS atomik di `PksController`. |
| **DB-01/02/05** | `cascadeOnDelete()` ke `users` pada log/dokumen, indeks `reminder_logs` non-unique, & kurang indeks komposit performa | High | **Selesai** | Menambahkan migrasi `2026_11_26_000001_wave2_integrity_and_indexes.php` untuk indeks performa, konversi `reminders_unique_check` menjadi `unique`, dan konversi FK ke `nullOnDelete()`. |

---

## 3. Rincian Perubahan per File

### A. State Machine & Domain Logic
1. **[app/Services/AgreementStageService.php](file:///c:/laragon/www/sitala/app/Services/AgreementStageService.php)**
   * Menambahkan `lockForUpdate()` di dalam `DB::transaction()` pada `advanceStage()`, `rollbackStage()`, `completeAgreement()`, `cancelAgreement()`, `reopenAgreement()`, dan `createRenewalAgreement()`.
   * Memblokir bypass Tahap 5 di `evaluateGate()` dan `advanceStage()`, menambahkan guard `status === 'proses'`, memperbaiki versi dinamis `signed_mou`, fallback `planned_duration_months`, serta pembersihan file saat gagal transaksi.
   * Memperbaiki `detectDuplicate()` dan escaping wildcard di `generateReferenceNo()`.
2. **[app/Models/Agreement.php](file:///c:/laragon/www/sitala/app/Models/Agreement.php)**
   * Memperbaiki `signedDocument()` menggunakan `ofMany(...)` dengan filter closure `category = 'signed_mou'`.
   * Menambahkan `->withTrashed()` pada relasi historis `partner()`, `department()`, `pic()`, dan `creator()`.
   * Memperbaiki `daysInCurrentStage()` (`startOfDay()`) dan menambahkan penanganan `status === 'kedaluwarsa'` di `expiryStatus()`.

### B. Controllers
3. **[app/Http/Controllers/DashboardController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/DashboardController.php)**
   * Men-scope seluruh KPI, funnel, proyeksi 12 bulan, daftar kritis, dan `$stalledCount` untuk role `unit`/`pic`.
   * Menyelaraskan label tahap dengan `Agreement::stageNames()`, memperbaiki filter aksi (`legal`: Tahap `3, 4`; `humas`: Tahap `1, 2, 5`), serta menyederhanakan query proyeksi bulanan menjadi 1 query.
4. **[app/Http/Controllers/AgreementDocumentController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/AgreementDocumentController.php)**
   * Otorisasi sebelum validasi di `store()`, transaksi + `lockForUpdate()` + `withTrashed()->max('version')` di `store()` & `uploadSignedDocument()`, penghapusan efek tulis disk pada `preview()` (`GET`), sanitasi nama file pada `download()`, dan pembatasan update metadata MoU pada `uploadSignedDocument()` hanya bagi user dengan izin `update`.
5. **[app/Http/Controllers/AgreementActiveController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/AgreementActiveController.php)**
   * Menyelaraskan definisi MoU `aktif` (belum melewati `end_date`) dan `expired` antara KPI dan tabulasi.
6. **[app/Http/Controllers/AgreementProcessController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/AgreementProcessController.php)**
   * Menambahkan eager load `renewals` pada `index()`, `Rule::exists(...)->whereNull('deleted_at')` pada `store()`, dan rentang durasi `min:1|max:120` pada `complete()`.
7. **[app/Http/Controllers/DepartmentController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/DepartmentController.php)** & **[PartnerController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/PartnerController.php)**
   * Menambahkan `$request->boolean('is_active')` pada `DepartmentController::update()`, serta pengecekan relasi `withTrashed()`, `users()`, dan `Pks` sebelum soft-delete unit/mitra.
8. **[app/Http/Controllers/PksController.php](file:///c:/laragon/www/sitala/app/Http/Controllers/PksController.php)**
   * Mengamankan penggantian file pada `update()` agar file lama hanya dihapus setelah update database berhasil, dan mempertahankan `department_id` lama bila tidak dikirim.

### C. Migrasi Database & Pengujian
9. **[database/migrations/2026_11_26_000001_wave2_integrity_and_indexes.php](file:///c:/laragon/www/sitala/database/migrations/2026_11_26_000001_wave2_integrity_and_indexes.php)** *(Baru)*
   * Menambahkan indeks performa pada `agreements`, `notification_logs`, `activity_logs`, dan `users`.
   * Mengubah `reminders_unique_check` pada `reminder_logs` menjadi `unique` index (disertai deduplikasi aman sebelum konversi).
   * Mengubah foreign key `uploaded_by_id`, `actor_id`, dan `user_id` menjadi `nullOnDelete()` (pada driver MySQL/non-SQLite) agar audit trail dan dokumen tidak terhapus otomatis jika user dihapus permanen.
10. **[tests/Feature/DashboardAndAuditTrailTest.php](file:///c:/laragon/www/sitala/tests/Feature/DashboardAndAuditTrailTest.php)** & **[tests/Feature/WorkflowWave2Test.php](file:///c:/laragon/www/sitala/tests/Feature/WorkflowWave2Test.php)**
    * Menyesuaikan stage uji Legal ke Tahap `3` dan menambahkan 7 pengujian regresi Gelombang 2.

---

## 4. Langkah Eksekusi Migrasi di Server/Lokal

Setelah menarik perubahan Gelombang 2, jalankan migrasi database:

```bash
php artisan migrate
```

*(Migrasi secara otomatis membersihkan potensi baris duplikat di `reminder_logs` sebelum menerapkan `unique` index dan mengonversi foreign key ke `nullOnDelete()`.)*

---

## 5. Roadmap Gelombang Selanjutnya

* **Gelombang 3 (Async Queue, Scheduler, Import & Report):** Mengubah notifikasi ke `ShouldQueue` Job, mengimplementasikan notifikasi perpindahan tahap (FR-42), memperbaiki parsing tanggal & preview Excel import, sanitasi Excel Formula Injection di laporan, dan memperbaiki `CheckAgreementExpiryCommand`.
* **Gelombang 4 (UI/UX Polish, Hygiene & Coverage):** Menampilkan `$errors->any()` global di layout, memperbaiki tombol WA & tampilan PIC di `show.blade.php`, merapikan artefak root repo & `.gitignore`, serta melengkapi unit/feature tests.

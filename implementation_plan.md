# Rencana Implementasi: SI TALA — Sistem Informasi Tindak Lanjut Kerja Sama
**Instansi:** RSUD Sidawangi · **Fokus:** Fase 1 (Manajemen MoU) · **Versi:** 1.0 · **Tanggal:** 28 September 2026

Rencana implementasi ini dirancang secara sistematis ke dalam **8 Tahap Pengembangan** yang terstruktur, bertahap, dan dapat diuji secara mandiri pada setiap tahapannya, selaras dengan dokumen [prd.md](file:///c:/laragon/www/sitala/prd.md) (Versi 1.1).

---

## Ringkasan 8 Tahap Implementasi

```mermaid
graph LR
    T1[Tahap 1:<br>Inisialisasi & UI] --> T2[Tahap 2:<br>Database & Model]
    T2 --> T3[Tahap 3:<br>Auth & Master]
    T3 --> T4[Tahap 4:<br>Siklus 6 Tahap MoU]
    T4 --> T5[Tahap 5:<br>Berkas & PDF Viewer]
    T5 --> T6[Tahap 6:<br>MoU Aktif & Impor]
    T6 --> T7[Tahap 7:<br>Reminder & Notifikasi]
    T7 --> T8[Tahap 8:<br>Dashboard & UAT]
```

| Tahap | Fokus Utama | Estimasi Keluaran | Status |
| :---: | :--- | :--- | :---: |
| **Tahap 1** | Inisialisasi Proyek, Konfigurasi Lingkungan & Desain Sistem UI | Proyek Laravel 11/12 aktif, layout Blade, Tailwind CSS, Alpine.js, Git | ✅ Selesai |
| **Tahap 2** | Skema Basis Data, Model Eloquent & Seeder Komprehensif | Seluruh tabel migrasi, relasi model, data master awal (RSUD Sidawangi) | ✅ Selesai |
| **Tahap 3** | Autentikasi, Hak Akses (RBAC), Profil & Manajemen Master Data | Login, manajemen user, unit pengusung, mitra, master template persyaratan | ✅ Selesai |
| **Tahap 4** | Siklus Proses 6 Tahap MoU & Engine Validasi *Gate* | Alur Tahap 1 s/d 5, form TTD, Kanban & Tabel, rollback dengan alasan | ✅ Selesai |
| **Tahap 5** | Manajemen Berkas Aman & In-App PDF Document Viewer | Storage privat, otorisasi unduhan, peninjau PDF instan di browser | ✅ Selesai |
| **Tahap 6** | Manajemen MoU Aktif, Klausul Auto-Renewal & Impor Excel | Monitoring masa berlaku, perpanjangan, modul unggah spreadsheet data lama | ✅ Selesai |
| **Tahap 7** | Mesin Pengingat Multi-Kanal, Penjadwal & Sistem Eskalasi | Scheduler harian, 4 kanal (Web, Email, WA, Telegram), eskalasi & digest | ⏳ Siap Dikerjakan |
| **Tahap 8** | Dashboard Eksekutif, Audit Trail, Pengujian & Persiapan Go-Live | Dashboard KPI, log audit, automated testing, optimasi & dokumentasi rilis | Menunggu |

---

## Rincian Tahap Implementasi

### Tahap 1: Inisialisasi Proyek, Konfigurasi Lingkungan & Desain Sistem UI
*Tujuan: Menyiapkan pondasi teknis, toolchain frontend modern, dan kerangka desain antarmuka rumah sakit yang elegan dan responsif.*

* **1.1 Setup Framework & Environment**:
  * Inisialisasi proyek Laravel (PHP 8.3+) di direktori `c:/laragon/www/sitala`.
  * Konfigurasi koneksi database MySQL Laragon (`sitala_db`) pada file `.env`.
  * Inisialisasi repositori Git lokal untuk pelacakan kode sumber.
* **1.2 Setup Frontend Toolchain**:
  * Konfigurasi Vite, Tailwind CSS, dan Alpine.js.
  * Penambahan font Google modern (**Plus Jakarta Sans**).
  * Konfigurasi palet warna identitas RSUD Sidawangi (Teal/Emerald `#0f766e`, Slate/Neutral hangat).
* **1.3 Kerangka Tata Letak Utama (Master Layout Blade)**:
  * Layout responsif: Sidebar navigasi gelap, Header terang (memuat search bar, icon bell notifikasi dengan badge indikator, dan menu profil pengguna).
  * Komponen reusable: Card kontras, Modal dialog (Alpine.js), Toast notifikasi, Lencana status (*status badges*), Breadcrumbs, dan tombol aksi standar.

---

### Tahap 2: Skema Basis Data, Model Eloquent & Seeder Fondasi
*Tujuan: Mewujudkan seluruh struktur tabel relasional sesuai ERD di PRD, lengkap dengan relasi Eloquent dan data awal RSUD.*

* **2.1 Pembuatan Migrations Database**:
  * Tabel Organisasi & Pengguna: `users`, `departments`, `settings`.
  * Tabel Mitra & Persyaratan: `partners`, `requirement_templates`.
  * Tabel Inti Kerja Sama: `agreements`, `agreement_requirements`, `agreement_documents`, `agreement_stage_logs`, `agreement_comments`.
  * Tabel Notifikasi & Pengawasan: `reminder_logs`, `notification_logs`, `activity_logs`.
  * Penerapan indeks performa, relasi *foreign keys*, dan fitur *soft deletes* pada entitas penting.
* **2.2 Pembuatan Model Eloquent & Relasi**:
  * Model lengkap dengan definisi `$fillable`, `$casts` (datetime, array JSON, boolean), dan relasi antar tabel (One-to-Many, Many-to-Many).
  * Pembuatan query scopes (contoh: `scopeActive()`, `scopeExpiringSoon()`, `scopeByDepartment()`).
* **2.3 Database Seeders**:
  * Seeder Pengguna Default (5 peran: Admin IT, Humas, Legal, Direktur/Pimpinan, PIC Unit Diklat).
  * Seeder Unit Kerja RSUD Sidawangi (Bagian Diklat, Bidang Pelayanan Medis, Bidang Keperawatan, Instalasi Farmasi, dll.).
  * Seeder Template Persyaratan Bawaan berdasarkan kategori mitra (Pendidikan, Faskes Rujukan, Vendor/Pengadaan, Pemerintahan).
  * Seeder Pengaturan Default (`settings`: batas stalled 14 hari, ambang pengingat, format nomor registrasi).

---

### Tahap 3: Autentikasi, Hak Akses (RBAC), Profil & Manajemen Master Data
*Tujuan: Membangun gerbang otorisasi yang aman dan fitur pengelolaan data master pendukung kerja sama.*

* **3.1 Sistem Autentikasi & Otorisasi**:
  * Fitur Login (email & password), proteksi *rate limiting* (brute force), dan logout aman.
  * Implementasi Role-Based Access Control (RBAC) pada tingkat server (Laravel Middleware & Policies: `AgreementPolicy`, `PartnerPolicy`, dll.).
* **3.2 Halaman Profil Pengguna & Preferensi Notifikasi**:
  * Form ubah profil, kata sandi, input nomor WhatsApp, dan input Chat ID Telegram.
  * Antarmuka pemilihan kanal notifikasi aktif (toggle: Notifikasi Web, Email, WhatsApp, Telegram).
  * Fitur tombol "Kirim Pesan Uji Coba" untuk memvalidasi nomor WA / Telegram / Email pengguna.
* **3.3 Modul Manajemen Pengguna (Admin IT)**:
  * CRUD akun staf RSUD: penetapan peran, penugasan unit kerja, dan toggle aktif/nonaktif.
* **3.4 Modul Master Unit Pengusung & Mitra**:
  * CRUD Unit Kerja RSUD Sidawangi.
  * CRUD Mitra Kerja Sama: pencatatan nama instansi, kategori mitra, alamat lengkap, dan narahubung PIC.
  * Halaman Detail Profil Mitra: menampilkan daftar riwayat seluruh MoU yang pernah dijalin.
* **3.5 Manajemen Master Template Checklist Persyaratan**:
  * Konfigurasi daftar berkas wajib per kategori mitra oleh Admin.

---

### Tahap 4: Siklus Proses 6 Tahap MoU & Engine Validasi Gate `[SELESAI & TERUJI]`
*Tujuan: Mengimplementasikan jantung proses SI TALA, yaitu alur kerja 6 tahap dari inisiasi sampai penandatanganan.*

* **4.1 Inisiasi MoU (Tahap 1: Penjajakan Awal)**:
  * Form pembuatan MoU: Judul kerja sama, pemilihan mitra, kategori, unit pengusung, estimasi durasi, dan ruang lingkup.
  * Penomoran internal otomatis sistem (contoh: `TALA/2026/0001`).
  * Deteksi anti-duplikasi otomatis (peringatan jika mitra sudah memiliki MoU aktif serupa).
* **4.2 Detail MoU & Visual Stepper 6 Tahap**:
  * Halaman detail terstruktur: Stepper indikator tahapan di header; layout tab (Ringkasan, Persyaratan, Dokumen, Diskusi Internal, Riwayat Tahap).
  * Panel dinamis "Tindakan Berikutnya & Hambatan Gate" di sisi kanan.
* **4.3 Engine Validasi Gate & Aksi Tahapan**:
  * **Tahap 2 (Pengumpulan Persyaratan)**: Sistem meng-generate checklist otomatis dari master template; Humas mencentang pemenuhan dan mengunggah berkas. *Gate*: Dilarang lanjut jika checklist wajib belum 100% terpenuhi.
  * **Tahap 3 & 4 (Drafting Awal & Drafting Akhir)**: Akses khusus Legal untuk mengunggah draf hasil telaah hukum. *Gate*: Wajib ada file draft terunggah.
  * **Tahap 5 (Pengajuan Tanda Tangan)**: Form penyelesaian oleh Humas & Pimpinan. *Gate*: Wajib mengisi Nomor Resmi MoU, Tanggal TTD, Tanggal Mulai & Berakhir, serta mengunggah scan PDF dokumen bertanda tangan.
  * **Tahap 6 (Selesai/Aktif)**: Transisi otomatis menjadi MoU Aktif dan penjadwalan reminder masa berlaku.
* **4.4 Mekanisme Pengembalian (*Rollback*) & Pembatalan**:
  * Tombol "Kembalikan Tahap" dengan modal input alasan wajib; dicatat di riwayat `agreement_stage_logs`.
  * Pembatalan MoU dengan pencatatan alasan resmi, serta fitur buka kembali (*re-open*) bagi pihak berwenang.
* **4.5 Tampilan Ganda Antarmuka**:
  * Mode Tampilan Tabel dengan filter komprehensif (Tahap, Unit, Kategori Mitra, Pencarian).
  * Mode Papan Kanban (6 kolom tahap, kartu MoU interaktif, indikator durasi tertahan dengan badge merah jika > 14 hari).

---

### Tahap 5: Manajemen Berkas Aman & In-App PDF Document Viewer `[SELESAI & TERUJI]`
*Tujuan: Menjamin keamanan berkas rahasia RSUD serta memberikan kemudahan peninjauan draf langsung di aplikasi.*

* **5.1 Arsitektur Penyimpanan Privat**:
  * Penyimpanan file di direktori non-publik (`storage/app/private/agreements/{agreement_id}/...`).
  * Controller unduhan berkas yang mewajibkan otorisasi policy (mencegah eksfiltrasi data via direct link).
  * Validasi file: tipe berkas yang diizinkan (PDF, DOCX) dengan batas ukuran maksimal 10 MB.
* **5.2 In-App PDF Document Viewer**:
  * Integrasi peninjau dokumen langsung di dalam aplikasi (modal/drawer preview PDF).
  * Pimpinan dan Legal dapat memeriksa isi draf dan scan dokumen asli tanpa perlu mengunduh file ke perangkat pribadi.
* **5.3 Pengelolaan Versi Dokumen (*Versioning*)**:
  * Riwayat draf (v1, v2, v3...) tercatat lengkap dengan identitas pengunggah, ukuran berkas, dan waktu unggah.

---

### Tahap 6: Manajemen MoU Aktif, Klausul Auto-Renewal & Impor Massal Excel `[SELESAI & TERUJI]`
*Tujuan: Memantau MoU yang sedang berjalan, menangani kasus hukum khusus, dan mempermudah migrasi ratusan data lama.*

* **6.1 Halaman Pemantauan MoU Aktif**:
  * Tabulasi cerdas: *Semua Aktif*, *Segera Berakhir (≤ 90 hari)*, *Kedaluwarsa*, dan *Dibatalkan*.
  * Indikator progres masa berlaku: visual bar persentase waktu berjalan dan lencana warna (Aman, Perhatian, Segera, Kritis, Kedaluwarsa) dilengkapi teks sisa hari.
* **6.2 Klausul Perpanjangan Otomatis (*Auto-Renewal*)**:
  * Pengaturan opsi auto-renewal dan batas sanggah (*notice period*, misal: 30/60/90 hari).
  * Logika pengingat bergeser memantau batas waktu pengajuan surat keberatan.
* **6.3 Alur Perpanjangan Kerja Sama (*Renewal Link*)**:
  * Tombol "Ajukan Perpanjangan" pada MoU aktif/kedaluwarsa.
  * Membuat draf proses baru yang menautkan `renewal_of_id` ke MoU sebelumnya dan langsung memulai di Tahap 2.
* **6.4 Modul Impor Massal Data Eksisting (Excel/CSV)**:
  * Fitur unduh template spreadsheet resmi RSUD.
  * Form unggah file Excel/CSV dengan tahapan validasi:
    1. Parsing kolom: Nama Mitra, Kategori, Unit Pengusung, Nomor MoU, Tanggal Mulai & Berakhir.
    2. Preview tabel data sebelum disimpan (validasi baris error).
    3. Simpan massal (*batch insert*) ke database secara instan.

---

### Tahap 7: Mesin Pengingat Multi-Kanal, Penjadwal & Sistem Eskalasi `[SELESAI & TERUJI]`
*Tujuan: Memastikan tidak ada kerja sama yang kedaluwarsa tanpa terdeteksi dan tidak ada proses yang macet.*

* **7.1 Arsitektur Notifikasi Berbasis Adapter**:
  * Service layer pengirim notifikasi yang independen (*fail-safe*):
    * **Kanal 1: Notifikasi Web (In-App)** &rarr; Tersimpan di database, memicu badge lonceng di header.
    * **Kanal 2: Email (SMTP RSUD)** &rarr; Pengiriman email HTML responsif terformat resmi.
    * **Kanal 3: Telegram Bot API** &rarr; Pengiriman pesan instan ke Chat ID pengguna.
    * **Kanal 4: WhatsApp Gateway Adapter** &rarr; Kompatibel dengan Fonnte atau WA Cloud API resmi.
* **7.2 Background Queue Worker**:
  * Eksekusi seluruh pengiriman pesan di latar belakang (*queue:work*) agar aplikasi web tetap cepat tanpa delay.
* **7.3 Penjadwal Tugas Otomatis (Laravel Scheduler)**:
  * Command `php artisan tala:check-expiry`: Berjalan setiap hari pukul 07.00 WIB.
    * Memeriksa ambang masa berlaku: H-180, H-90, H-60, H-30, H-14, H-7, dan Hari-H.
    * Mengubah status menjadi *Kedaluwarsa* secara otomatis saat tanggal berakhir terlewat.
    * Logika *catch-up*: Ambang yang terlewat akibat server mati tetap dikirimkan saat scheduler aktif kembali.
  * Pengecekan MoU tertahan: Peringatan ke PIC pada hari ke-14; eskalasi otomatis ke Pimpinan pada hari ke-21.
  * Command `php artisan tala:send-weekly-digest`: Setiap Senin pukul 08.00 WIB mengirimkan ringkasan status ke Direktur/Pimpinan.
* **7.4 Log Pemantauan Notifikasi**:
  * Halaman log notifikasi bagi Admin IT untuk memantau status kirim (berhasil/gagal) dan pesan error setiap kanal.

---

### Tahap 8: Dashboard Eksekutif, Audit Trail, Pengujian & Persiapan Go-Live `[SELESAI & TERUJI]`
*Tujuan: Mempersiapkan aplikasi untuk siap pakai di tingkat manajemen RSUD, menjamin kualitas, dan siap diluncurkan.*

* **8.1 Dashboard Eksekutif**:
  * Kartu ringkasan metrik (Total MoU Proses, Aktif, Segera Berakhir, Kedaluwarsa).
  * Diagram sebaran per tahap alur kerja.
  * Widget daftar prioritas *"Menunggu Tindakan Anda"* (terfilter sesuai peran login).
  * Grafik proyeksi MoU yang akan berakhir per bulan (12 bulan ke depan).
* **8.2 Pusat Log Audit (*Audit Trail Viewer*)**:
  * Pencatatan tak terhapuskan atas setiap aksi sensitif (login, perubahan tahap, unduhan dokumen, pembatalan).
  * Tampilan filter audit trail berdasarkan pengguna, jenis aksi, dan tanggal bagi Admin IT.
* **8.3 Pengujian Otomatis & Kualitas Kode (*Testing*)**:
  * Pembuatan Automated Feature Tests (Pest / PHPUnit):
    * Uji integritas alur 6 tahap dan validasi gate.
    * Uji pembatasan otorisasi role (verifikasi status HTTP 403 untuk akses ilegal).
    * Uji scheduler pengingat masa berlaku dan pencegahan notifikasi duplikat.
    * Uji modul impor spreadsheet Excel.
* **8.4 Optimasi & Dokumentasi Operasional**:
  * Optimasi kinerja produksi: route caching, config caching, view caching, query indexing.
  * Penyusunan Panduan Singkat Pengguna (*User Guide*) per peran: Admin IT, Humas, Legal, dan Pimpinan.

---

## Ketergantungan Antar-Tahap

```
Tahap 1 (Inisialisasi & UI Layout)
   └──> Tahap 2 (Database & Seeder)
           └──> Tahap 3 (Auth, RBAC & Master Data)
                   └──> Tahap 4 (Siklus 6 Tahap MoU & Gate)
                           └──> Tahap 5 (Manajemen Berkas & PDF Viewer)
                           └──> Tahap 6 (MoU Aktif & Impor Excel)
                                   └──> Tahap 7 (Pengingat & Notifikasi)
                                           └──> Tahap 8 (Dashboard, Testing & Go-Live)
```

Setiap tahap dirancang berurutan sehingga menghasilkan modul fungsional yang dapat langsung ditinjau dan divalidasi kinerjanya sebelum melangkah ke tahap berikutnya.

# SI TALA (Sistem Informasi Tata Kelola Kerja Sama)
### Rumah Sakit Umum Daerah Sidawangi Provinsi Jawa Barat

[![Laravel](https://img.shields.io/badge/Laravel-11%2F12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-8BC0D0?style=for-the-badge&logo=alpine.js&logoColor=black)](https://alpinejs.dev)
[![MySQL](https://img.shields.io/badge/MySQL-005C84?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Tests](https://img.shields.io/badge/Tests-69%20Passed%20(301%20Assertions)-success?style=for-the-badge&logo=github-actions&logoColor=white)]()

---

## 📌 Ringkasan Eksekutif

**SI TALA** adalah platform tata kelola naskah kerja sama (MoU dan PKS) yang dibangun khusus untuk **RSUD Sidawangi Provinsi Jawa Barat**. Sistem ini mengotomatisasi siklus hidup dokumen kerja sama dari inisiasi awal hingga evaluasi berkala, menjamin keamanan arsip privat, memfasilitasi koordinasi lintas bagian (Humas, Legal, Unit Pengusung, dan Direksi), serta memenuhi kepatuhan standar akreditasi rumah sakit Kementerian Kesehatan RI (**STARKES - Tata Kelola Rumah Sakit / TKRS 6 & TKRS 7**).

---

## ✨ Fitur Utama Sistem

### 1. 🔄 6 Tahapan Siklus Hidup MoU (*End-to-End Governance*)
- **Tahap 1 - Penjajakan Awal:** Registrasi MoU, pengisian profil kemitraan, kategori kerja sama, dan estimasi waktu.
- **Tahap 2 - Pengumpulan Persyaratan:** Manajemen checklist syarat administratif & teknis dengan validasi checklist interaktif.
- **Tahap 3 - Drafting Awal:** Penyusunan dan penelaahan substansi naskah kerja sama bersama bagian Hukum (Legal).
- **Tahap 4 - Drafting Akhir:** Finalisasi redaksional klausul kerja sama dan telaah hukum.
- **Tahap 5 - Pengajuan TTD Direktur:** Proses persetujuan pimpinan, pencatatan **Nomor Resmi MoU Ganda (No. Resmi RSUD Sidawangi & No. Resmi Mitra Pihak Kedua)**, validasi dokumen basah/elektronik, dan input tanggal penandatanganan.
- **Tahap 6 - Selesai & Aktif:** Manajemen masa berlaku, perhitungan otomatis countdown kedaluwarsa, pemantauan status renewal otomatis (*Auto-Renewal*), dan riwayat perpanjangan (*addendum*).

### 2. 📑 Manajemen PKS Teknis Turunan
- Pembuatan dan pelacakan Perjanjian Kerja Sama (PKS) operasional yang menginduk pada MoU.
- Monitoring unit kerja pelaksana teknis, periode berlaku, nilai kontrak nominal, dan penomoran PKS terstruktur.

### 3. 🔗 Portal Mandiri Mitra Eksternal (*Magic Link Upload*)
- Fasilitas unggah dokumen persyaratan mandiri untuk pihak kedua/mitra kerja sama tanpa perlu membuat akun atau login.
- Akses diamankan dengan token kriptografi acak 64-karakter dan masa kedaluwarsa token otomatis (default: 7 hari).

### 4. ⭐ Evaluasi Kinerja & Mutu Kemitraan Berkala
- Formulir evaluasi kepuasan kemitraan dengan 5 aspek penilaian (skala 1-5):
  1. Pemenuhan Hak & Kewajiban Perjanjian.
  2. Ketepatan Waktu Pelaksanaan / Layanan.
  3. Kualitas Komunikasi & Responsivitas Koordinasi.
  4. Kepatuhan Standar RSUD Sidawangi & Regulasi.
  5. Manfaat / Dampak Mutu bagi Pasien & RSUD.
- Rekomendasi tindak lanjut formal: Perpanjang tanpa catatan, perpanjang dengan addendum, tinjau ulang direksi, atau tidak diperpanjang.

### 5. 🏥 Modul Kepatuhan Akreditasi STARKES Kemenkes
- Klasifikasi kontrak sesuai standar akreditasi Kemenkes:
  - **TKRS 6:** Kontrak Klinis (Pelayanan Medis, Rujukan, Faskes, Nakes).
  - **TKRS 7:** Kontrak Manajemen (Pengadaan, IT, Parkir, Keamanan, Jasa Boga, Logistik).
- Pemantauan status evaluasi tahunan untuk menjamin bukti eviden kepatuhan saat survei akreditasi rumah sakit.

### 6. 📊 Pusat Pelaporan & Rekapitulasi Data (*Reporting*)
- Pratinjau interaktif data kemitraan dengan filter dinamis: Bagian pengusung, status MoU, kategori, mitra kerja sama, dan tipe STARKES.
- Menampilkan penomoran resmi ganda: **No. Resmi RSUD Sidawangi** dan **No. Resmi Mitra Pihak Kedua**.
- Menampilkan rincian **PIC Mitra** (Nama PIC, nomor telepon, dan email narahubung pihak kedua).
- **Ekspor Excel (.xlsx):** Format rapi berstandar Kop Resmi Pemprov Jabar, metrik ringkasan, kolom terpisah Nomor Resmi RSUD & Mitra, serta kontak PIC Mitra.
- **Ekspor PDF Resmi:** Dokumen cetak siap tanda tangan berformat Kop Surat Resmi RSUD Sidawangi Provinsi Jawa Barat dengan identitas kedua nomor resmi.

### 7. 🔔 Mesin Notifikasi & Peringatan Kedaluwarsa Otomatis
- Scheduler otomatis mendeteksi perjanjian yang akan habis masa berlakunya pada **H-90, H-60, dan H-30 hari**.
- Sistem multi-channel (Database Notification, WhatsApp Gateway, dan Email).
- Log rekam jejak notifikasi (*delivery status*, timestamp, dan riwayat penerima).

### 8. 🛡️ Penampil PDF Privat (*Secure In-App Stream Viewer*)
- Berkas fisik dokumen tersimpan di luar web root publik (`storage/app/private/`).
- Penampil berkas PDF langsung di aplikasi tanpa mengekspos direktori server.
- Dioptimalkan untuk Chromium/Edge/Firefox dengan dukungan *HTTP byte-range requests* dan tombol pintas tab baru/unduh.

### 9. 🔍 Audit Trail Forensik Tak Terhapuskan (*Activity Logs*)
- Pencatatan otomatis setiap aksi pengguna: login/logout, pembuatan MoU, pergerakan tahapan (*advancement/rollback*), unggah & pratinjau berkas, pembatalan, dan ekspor data.
- Menangkap nama aktor, peran (*role*), alamat IP, rincian peramban (*User Agent*), dan *timestamp* resmi zona waktu Jakarta (WIB / GMT+7).

---

## 👥 Matriks Hak Akses Pengguna (*RBAC*)

| Hak Akses / Fitur | Admin | Humas | Legal / Hukum | Direktur / Pimpinan | PIC Unit Pengusung |
|---|:---:|:---:|:---:|:---:|:---:|
| Manajemen Data Master (Unit & Mitra) | ✅ | ✅ | ❌ | ❌ | ❌ |
| Inisiasi Naskah MoU Baru | ✅ | ✅ | ❌ | ❌ | ✅ (Terbatas) |
| Checklist Persyaratan & Verifikasi | ✅ | ✅ | ✅ | ❌ | ✅ |
| Unggah Draf Naskah & Versioning | ✅ | ✅ | ✅ | ❌ | ✅ |
| Pengajuan & Persetujuan TTD | ✅ | ✅ | ✅ | ✅ | ❌ |
| Manajemen PKS Turunan | ✅ | ✅ | ✅ | ❌ | ✅ |
| Pengisian Evaluasi Kemitraan | ✅ | ✅ | ✅ | ❌ | ✅ |
| Ekspor Laporan Excel & PDF | ✅ | ✅ | ✅ | ✅ | ✅ |
| Manajemen Hak Akses Pengguna | ✅ | ❌ | ❌ | ❌ | ❌ |
| Forensik Audit Trail Sistem | ✅ | ❌ | ❌ | ❌ | ❌ |

---

## 💻 Kebutuhan Sistem (*System Requirements*)

- **PHP:** Versi 8.2 atau lebih baru (PHP 8.3 / 8.5 didukung penuh).
- **Ekstensi PHP Wajib:** `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd`, `zip`, `curl`.
- **Database:** MySQL 8.0+ atau MariaDB 10.4+.
- **Composer:** Versi 2.x+.
- **Node.js:** Versi 18+ & NPM (untuk kompilasi aset frontend).
- **Web Server:** Nginx, Apache, atau Laragon / PHP Built-in Server.

---

## 🚀 Panduan Instalasi Lokal

### 1. Kloning Repositori
```bash
git clone https://github.com/username/sitala.git
cd sitala
```

### 2. Instalasi Dependensi PHP
```bash
composer install
```

### 3. Konfigurasi Lingkungan (.env)
Salin berkas template lingkungan:
```bash
# Windows PowerShell
copy .env.example .env

# Linux / macOS
cp .env.example .env
```

Buka berkas `.env` dan sesuaikan koneksi database Anda:
```env
APP_NAME="SI TALA RSUD Sidawangi"
APP_TIMEZONE=Asia/Jakarta
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sitala_db
DB_USERNAME=root
DB_PASSWORD=
DB_TIMEZONE="+07:00"
```

### 4. Pembuatan Kunci Aplikasi (*App Key*)
```bash
php artisan key:generate
```

### 5. Migrasi dan Seeder Database
Jalankan migrasi tabel beserta data awal bawaan (*users, master departments, partners, templates, settings*):
```bash
php artisan migrate --seed
```

### 6. Pembuatan Tautan Penyimpanan (*Storage Link*)
```bash
php artisan storage:link
```

### 7. Kompilasi Aset Frontend (Opsional)
Aset CSS dan JS telah terintegrasi. Jika Anda ingin melakukan kompilasi kustom:
```bash
npm install
npm run build
```

### 8. Menjalankan Aplikasi
```bash
php artisan serve
```
Buka peramban dan akses alamat: **`http://127.0.0.1:8000`**

---

## 🔑 Akun Bawaan untuk Demonstrasi (*Demo Credentials*)

Seluruh akun demo di bawah ini telah disiapkan oleh *database seeder*:

| Peran (*Role*) | Alamat Email | Kata Sandi | Deskripsi Wewenang |
|---|---|---|---|
| **Super Admin** | `admin@rsudsidawangi.id` | `password` | Akses penuh sistem, kelola user & audit log |
| **Humas & Kemitraan** | `humas@rsudsidawangi.id` | `password` | Inisiator MoU, kelola mitra, pantau siklus hidup |
| **Bagian Hukum (Legal)** | `legal@rsudsidawangi.id` | `password` | Telaah klausul draf naskah, validasi syarat |
| **Direktur RSUD** | `direktur@rsudsidawangi.id` | `password` | Persetujuan final naskah, dashboard pimpinan |
| **PIC Unit (Diklat)** | `unit.diklat@rsudsidawangi.id` | `password` | Pengusul kerja sama spesifik bagian diklat |

---

## ⏱️ Penjadwal Otomatis (*Task Scheduler & Commands*)

Sistem memiliki *artisan command* bawaan untuk memindai masa berlaku dokumen dan mengirimkan notifikasi H-90, H-60, dan H-30:

```bash
# Menjalankan pemindaian kedaluwarsa secara manual
php artisan tala:check-expiry

# Menjalankan scheduler lokal
php artisan schedule:work
```

Pada server produksi (*Linux/Nginx*), tambahkan baris berikut ke dalam crontab server (`crontab -e`):
```bash
* * * * * cd /path-to-sitala && php artisan schedule:run >> /dev/null 2>&1
```

---

## 🧪 Pengujian Otomatis (*Automated Tests*)

SI TALA dilengkapi dengan cakupan pengujian fitur menyeluruh (*Feature & Unit Tests*) berbasis PHPUnit:

```bash
# Menjalankan seluruh rangkaian tes (69 pengujian, 301 assertions)
php artisan test

# Menjalankan modul tertentu
php artisan test --filter=ReportAndExportTest
php artisan test --filter=DocumentSecurityAndViewerTest
php artisan test --filter=PksManagementTest
```

---

## 📂 Struktur Repositori Utama

```
sitala/
├── app/
│   ├── Console/Commands/        # Task scheduler & expiry checker
│   ├── Http/Controllers/        # Controller naskah, PKS, portal, reporting
│   ├── Models/                 # Eloquent Models (Agreement, Pks, Evaluation, dll)
│   ├── Policies/               # Matriks otorisasi keamanan RBAC
│   ├── Services/Report/        # Engine pelaporan PDF dan Excel
├── config/                     # Konfigurasi aplikasi & database
├── database/
│   ├── migrations/             # Struktur skema basis data
│   └── seeders/                # Data awal master & akun demonstrasi
├── resources/
│   └── views/                  # Antarmuka Blade (Dashboard, Agreements, PKS, dll)
├── routes/
│   └── web.php                 # Rute terproteksi RBAC dan rute portal publik
├── storage/app/private/        # Penyimpanan privat dokumen perjanjian terlindungi
└── tests/Feature/              # Rangkaian pengujian otomatis
```

---

## 📄 Lisensi

Platform SI TALA RSUD Sidawangi dirilis di bawah lisensi [MIT License](LICENSE).

---

## 🏥 Kontak & Dukungan
**Sub Bagian Hukum, Organisasi, dan Pemasaran (Humas)**  
**RSUD Sidawangi Provinsi Jawa Barat**  
Jl. Mayjen Sutoyo No. 1, Cirebon, Jawa Barat  
Email: [humas@rsudsidawangi.id](mailto:humas@rsudsidawangi.id)  
Website Resmi: [rsudsidawangi.jabarprov.go.id](https://rsudsidawangi.jabarprov.go.id)

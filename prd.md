# PRD: SI TALA — Sistem Informasi Tindak Lanjut Kerja Sama
**Instansi:** RSUD Sidawangi · **Fase:** 1 (Manajemen MoU) · **Versi:** 1.1 (Diperkaya Kebutuhan Operasional RSUD) · **Tanggal:** 28 September 2026

| Peran Dokumen | Nama |
| :--- | :--- |
| **Pemilik Produk** | Kepala Humas / Sub Bagian Kerja Sama RSUD Sidawangi |
| **Pemangku Kepentingan** | Humas, Bagian Hukum (Legal), Pimpinan (Direktur/Wadir), Admin IT, Unit Pengusung (Diklat, Yanmed, dll.) |
| **Tim Pengembang** | Tim Pengembang SI TALA |

---

## 1. Ringkasan
**SI TALA** adalah aplikasi web untuk mengelola seluruh siklus hidup *Memorandum of Understanding* (MoU) di lingkungan RSUD Sidawangi: mulai dari penjajakan awal usulan kerja sama, pemenuhan persyaratan, penelaahan hukum/drafting, penandatanganan resmi, hingga pemantauan masa berlaku dan proses perpanjangannya.

Aplikasi ini menggantikan pencatatan manual (spreadsheet terpisah, berkas fisik tercecer, chat grup) menjadi **satu sumber data tunggal (*Single Source of Truth*)** yang transparan, akuntabel, dan proaktif dengan mengirimkan pengingat otomatis multi-kanal (Notifikasi Internal, Email, WhatsApp, dan Telegram) sebelum masa berlaku MoU berakhir.

> **Satu Kalimat Nilai:**  
> *"Tidak ada MoU yang berakhir tanpa diketahui, tidak ada proses MoU yang macet tanpa ada yang tahu, dan seluruh berkas kemitraan tersimpan rapi untuk kesiapan audit/akreditasi."*

---

## 2. Latar Belakang dan Masalah

| # | Masalah Eksisting di RSUD | Dampak Riil |
| :--- | :--- | :--- |
| **M1** | Status pengajuan MoU tidak transparan antar unit | Humas, Unit Pengusung, dan Legal saling melempar tanya "sudah sampai mana?" |
| **M2** | Persyaratan mitra dikumpulkan via chat pribadi dan tidak standar | Dokumen legalitas mitra tercecer, drafting terhambat karena berkas tidak lengkap |
| **M3** | Draft dokumen revisi berceceran tanpa riwayat versi (*versioning*) | Risiko fatal penandatanganan draf redaksi yang belum disepakati Bagian Hukum |
| **M4** | Tanggal berakhir MoU dicatat manual di spreadsheet | Kerja sama layanan/rujukan/pendidikan berakhir mendadak (*lapse*), merugikan operasional RS |
| **M5** | Kesulitan penyusunan dokumen bukti telusur Akreditasi RS (STARKES) | Staf panik mencari arsip fisik perjanjian kerja sama saat visitasi akreditasi |
| **M6** | Data MoU lama menumpuk dan sulit ditelusuri | Tidak ada rekam jejak riwayat kemitraan terdahulu |

---

## 3. Tujuan dan Metrik Keberhasilan

| Tujuan | Metrik Keberhasilan | Target (6 Bulan Pasca Go-Live) |
| :--- | :--- | :--- |
| **Transparansi Proses** | Persentase MoU berproses yang statusnya ter-update di sistem | ≥ 95% |
| **Nol Kejadian MoU Lapse** | MoU aktif kedaluwarsa tanpa pengingat terkirim sebelumnya | **0 kasus** |
| **Keandalan Pengingat** | Pengingat terjadwal yang berhasil terkirim minimal di 1 kanal | ≥ 98% |
| **Kecepatan Akses Dokumen** | Waktu pencarian & pembukaan draf/dokumen TTD resmi | < 30 detik (via In-App Viewer) |
| **Kelengkapan Arsip Digital** | MoU aktif dengan scan dokumen bertanda tangan (PDF) lengkap | 100% |
| **Adopsi Sistem** | Pengguna aktif bulanan dari seluruh peran terkait di RSUD | ≥ 85% |

---

## 4. Ruang Lingkup

### 4.1 Fase 1 (Fokus Dokumen Ini)
1. **Pelacakan Proses 6 Tahap MoU**: Penjajakan Awal &rarr; Pengumpulan Persyaratan &rarr; Drafting Awal &rarr; Drafting Akhir &rarr; Pengajuan Tanda Tangan &rarr; Selesai/Aktif.
2. **Template Checklist Persyaratan Dinamis**: Template dokumen persyaratan otomatis berdasarkan kategori mitra (Pendidikan, Faskes Rujukan, Vendor/Pengadaan, Pemerintahan).
3. **Unit Pengusung Internal**: Pencatatan bagian/bidang pemilik kebutuhan (Diklat, Pelayanan Medis, Penunjang, dsb.).
4. **Pencegahan Duplikasi & Klausul Auto-Renewal**: Deteksi pengajuan kemitraan ganda serta pengelolaan MoU dengan klausul perpanjangan otomatis (*notice period*).
5. **Manajemen Dokumen & In-App PDF Viewer**: Penyimpanan dokumen privat, versioning draft, dan peninjauan dokumen langsung di browser tanpa wajib unduh.
6. **Modul Migrasi & Impor Massal**: Impor data MoU aktif eksisting dari Excel/CSV agar sistem langsung siap pakai.
7. **Sistem Pengingat Multi-Kanal & Eskalasi**: Otomatisasi notifikasi masa berlaku (H-180 s/d Hari-H) dan eskalasi MoU macet via Notifikasi Web, Email, WhatsApp, dan Telegram.
8. **Dashboard Eksekutif, Audit Log & Pengaturan**: Metrik ringkas, status per tahap, ringkasan mingguan (*Executive Digest*), audit trail lengkap.

### 4.2 Di Luar Fase 1 (Masuk Peta Jalan Rilis Berikutnya)
* Perjanjian Kerja Sama (PKS) teknis turunan MoU dan addendum rinci.
* Integrasi Tanda Tangan Elektronik (TTE) tersertifikasi (BSrE / PrivyID / Peruri).
* Tautan unggah mandiri berkas mitra eksternal (*Magic Link Upload*).
* Integrasi langsung dengan SIMRS (penjaminan rujukan pasien & klaim mitra).
* Evaluasi performa/kinerja mitra terstruktur (skoring kepuasan berkala).

---

## 5. Pengguna dan Hak Akses

### 5.1 Definisi Peran
1. **Admin IT**: Mengelola akun pengguna, konfigurasi kanal notifikasi, template persyaratan, data unit kerja, dan memantau log sistem.
2. **Humas (Inisiator & Koordinator)**: Mendaftarkan mitra, membuat inisiasi MoU, memilih unit pengusung, mengunggah persyaratan, memproses form penyelesaian TTD, mengajukan perpanjangan.
3. **Legal / Bagian Hukum**: Melakukan penelaahan hukum, menyusun dan mengunggah draft awal & akhir, menandai kesiapan draft untuk penandatanganan.
4. **Pimpinan (Direktur / Wadir Terkait)**: Memantau dashboard eksekutif, menyetujui/mengembalikan draf pada tahap tanda tangan, membatalkan MoU resmi, menerima *executive digest*.
5. **Unit Pengusung (Akses Terbatas)**: Mengusulkan draf kebutuhan kerja sama, memantau kemajuan MoU miliknya, dan berpartisipasi dalam diskusi/komentar.

### 5.2 Matriks Hak Akses (RBAC)

| Aksi Sistem | Admin IT | Humas | Legal | Pimpinan | Unit Pengusung |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Lihat Dashboard & Daftar MoU | ✓ | ✓ | ✓ | ✓ | ◐ Hanya miliknya |
| Buat Usulan MoU Baru | ✓ | ✓ | — | — | ✓ (Draf Usulan) |
| Kelola Data Mitra & Checklist Dokumen | ✓ | ✓ | ✓ | — | ◐ Unggah syarat |
| Lanjut Tahap 1 & 2 (Penjajakan, Persyaratan) | ✓ | ✓ | — | — | — |
| Lanjut Tahap 3 & 4 (Drafting Awal, Drafting Akhir) | ✓ | — | ✓ | — | — |
| Selesaikan Tahap 5 (Persetujuan Tanda Tangan) | ✓ | ✓ | — | ✓ | — |
| Kembalikan Tahap (Wajib Catatan Alasan) | ✓ | Sesuai tahap | Sesuai tahap | ✓ | — |
| Batalkan / Buka Kembali MoU | ✓ | ◐ Buka kembali | — | ✓ | — |
| In-App Preview & Unduh Dokumen | ✓ | ✓ | ✓ | ✓ | ✓ |
| Impor Data Massal Excel | ✓ | ✓ | — | — | — |
| Kelola Pengguna, Template, & Konfigurasi | ✓ | — | — | — | — |
| Komentar & Diskusi Internal | ✓ | ✓ | ✓ | ✓ | ✓ |

*(Keterangan: ✓ = Penuh, — = Tidak Ada, ◐ = Terbatas/Kondisional)*

---

## 6. Alur Bisnis dan Tahapan Kerja Sama

```mermaid
graph TD
    A[1. Penjajakan Awal<br>Humas / Unit Pengusung] -->|Gate: Ruang lingkup & unit terisi| B[2. Pengumpulan Persyaratan<br>Humas]
    B -->|Gate: Checklist dokumen lengkap| C[3. Drafting Awal<br>Legal]
    C -->|Gate: Dokumen draft awal terunggah| D[4. Drafting Akhir<br>Legal]
    D -->|Gate: Final draft terunggah & disetujui| E[5. Pengajuan Tanda Tangan<br>Pimpinan & Humas]
    E -->|Gate: No MoU, Tgl TTD/Berakhir, File PDF TTD| F[6. Selesai / Aktif<br>Sistem]
    F -->|Masa berlaku berjalan| G{Pemantauan Expired}
    G -->|H-180 s/d H-0| H[Pengingat Multi-Kanal]
    G -->|Tgl Berakhir Lewat| I[Status: Kedaluwarsa]
    F -->|Ajukan Perpanjangan| B
```

### 6.1 Rincian 6 Tahap Proses & Mekanisme *Gate*
1. **Tahap 1: Penjajakan Awal (PIC: Humas / Unit Pengusung)**
   * Aktivitas: Mengisi nama usulan kerja sama, mitra, unit pengusung, ruang lingkup awal, estimasi durasi, dan deteksi anti-duplikasi.
   * *Gate Lanjut*: Identitas mitra, unit pengusung, dan ruang lingkup wajib terisi.
2. **Tahap 2: Pengumpulan Persyaratan (PIC: Humas)**
   * Aktivitas: Sistem meng-generate checklist otomatis berdasarkan kategori mitra. Humas memverifikasi dan mengunggah berkas persyaratan mitra.
   * *Gate Lanjut*: Seluruh item dokumen wajib dalam checklist telah berstatus terpenuhi.
3. **Tahap 3: Drafting Awal (PIC: Legal)**
   * Aktivitas: Bagian Hukum menelaah klausul, menyusun draf awal, dan berdiskusi internal maupun dengan pihak mitra.
   * *Gate Lanjut*: File dokumen Draf Awal (PDF/DOCX) wajib diunggah ke sistem.
4. **Tahap 4: Drafting Akhir (PIC: Legal)**
   * Aktivitas: Finalisasi redaksi perjanjian setelah mengakomodasi masukan para pihak.
   * *Gate Lanjut*: File dokumen Draf Akhir terunggah dan ditandai siap tanda tangan.
5. **Tahap 5: Pengajuan Tanda Tangan (PIC: Pimpinan didampingi Humas)**
   * Aktivitas: Penandatanganan basah/resmi oleh Direktur RSUD dan Pimpinan Mitra.
   * *Gate Lanjut (Form Penyelesaian)*: Wajib menginput Nomor Resmi MoU, Tanggal Penandatanganan, Tanggal Mulai, Tanggal Berakhir (atau klausul Auto-Renewal), dan scan dokumen asli bertanda tangan (PDF).
6. **Tahap 6: Selesai / Aktif (PIC: Otomatis oleh Sistem)**
   * Status MoU otomatis berubah menjadi **Aktif**. Seluruh pengingat masa berlaku otomatis dijadwalkan oleh sistem.

### 6.2 Aturan Khusus & Mekanisme Pengendalian
* **Pengembalian Tahap (*Rollback*)**: Pengguna yang berwenang dapat mengembalikan MoU ke tahap sebelumnya dengan **kewajiban mengisi alasan tertulis**. Alasan ini tercatat permanen di riwayat aktivitas.
* **Deteksi Duplikasi**: Sistem memberi notifikasi peringatan jika ada usulan baru terhadap mitra yang sedang memiliki MoU aktif atau sedang dalam proses, mencegah kesepakatan ganda yang bertentangan.
* **Penanganan MoU Tertahan (*Stalled MoU*)**: Jika suatu MoU berhenti di satu tahap > 14 hari kerja tanpa aktivitas, sistem menandai kartu dengan border merah dan mengirim notifikasi peringatan. Jika mencapai 21 hari, sistem mengirim eskalasi ke Pimpinan/Kabag.
* **Perpanjangan MoU (*Renewal*)**: Dapat dipicu dari MoU Aktif atau Kedaluwarsa. Sistem membuat entitas MoU baru dengan relasi `renewal_of_id`, menyalin data mitra & unit pengusung, lalu langsung mengarahkan ke *Tahap 2: Pengumpulan Persyaratan*.
* **Klausul Perpanjangan Otomatis (*Auto-Renewal*)**: Untuk MoU dengan perpanjangan otomatis, pengguna mengaktifkan toggle auto-renewal dan batas sanggah (*notice period*, misal: 30/60/90 hari sebelum tanggal jatuh tempo).

---

## 7. Kebutuhan Fungsional

### 7.1 Autentikasi, Pengguna & Organisasi
* **FR-01 [P0]**: Login dengan email dan password, proteksi *brute-force* (rate limiting), dan logout aman.
* **FR-02 [P0]**: Role-Based Access Control (RBAC) pada level server (Laravel Policy/Middleware).
* **FR-03 [P0]**: Admin IT dapat menambah, mengedit, menonaktifkan akun pengguna, serta menetapkan peran dan unit kerja.
* **FR-04 [P0]**: Pengguna dapat mengelola profil pribadi, nomor WhatsApp, Chat ID Telegram, dan memilih preferensi kanal notifikasi aktif.
* **FR-05 [P0]**: Master data Unit Kerja / Departemen RSUD (nama unit, kepala unit, status aktif).
* **FR-06 [P1]**: Tombol "Kirim Pesan Uji Coba" per kanal (WhatsApp/Telegram/Email) di pengaturan profil pengguna.

### 7.2 Mitra & Master Template Persyaratan
* **FR-10 [P0]**: CRUD data mitra: nama instansi, kategori (Pendidikan, Faskes/Rujukan, Vendor/Swasta, Pemerintah), alamat, narahubung (PIC mitra, telepon, email).
* **FR-11 [P0]**: Master Template Checklist Persyaratan per Kategori Mitra yang dapat dikonfigurasi Admin.
* **FR-12 [P0]**: Proteksi integritas data: mitra yang memiliki riwayat MoU tidak dapat dihapus permanen (*soft delete only*).
* **FR-13 [P1]**: Tampilan profil mitra yang memuat seluruh riwayat kerja sama lampau dan aktif.

### 7.3 Manajemen Proses Pengajuan MoU
* **FR-20 [P0]**: Form inisiasi MoU: judul, mitra, kategori kerja sama, unit pengusung, PIC, target penyelesaian, estimasi durasi, dan nomor registrasi otomatis (*TALA-2026-0001*).
* **FR-21 [P0]**: Deteksi anti-duplikasi otomatis saat memilih mitra yang memiliki MoU aktif.
* **FR-22 [P0]**: Antarmuka ganda: Tampilan Tabel (filter tahap, unit, kategori, pencarian cepat) dan Tampilan Papan Kanban per tahap alur kerja.
* **FR-23 [P0]**: Halaman detail MoU komprehensif: Stepper status 6 tahap, tab informasi (Ringkasan, Persyaratan, Dokumen, Diskusi, Riwayat Log), dan panel panduan tindakan berikutnya.
* **FR-24 [P0]**: Aksi perpindahan tahap (Lanjut / Kembalikan) dengan verifikasi *gate* otomatis dan input catatan alasan wajib untuk pengembalian.
* **FR-25 [P0]**: Pengelolaan checklist persyaratan dinamis yang dapat disesuaikan per MoU.
* **FR-26 [P0]**: Manajemen dokumen terpusat: pengelompokan kategori (Persyaratan, Draft Awal, Draft Akhir, TTD Basah, Lainnya), pencatatan nomor versi, dan penyimpanan privat.
* **FR-27 [P0]**: **In-App PDF Viewer**: Peninjau dokumen PDF terintegrasi langsung di aplikasi dengan akses otorisasi aman (tanpa harus unduh berkas ke perangkat).
* **FR-28 [P0]**: Pembatalan MoU resmi (wajib menyertakan alasan pembatalan) dan kemampuan membuka kembali MoU (*re-open*).
* **FR-29 [P1]**: Ruang diskusi dan komentar berutas internal per dokumen MoU.
* **FR-30 [P1]**: Indikator MoU tertahan (*stalled counter*) dan pemicu eskalasi otomatis jika melewati ambang toleransi waktu (14 & 21 hari).

### 7.4 Manajemen MoU Aktif & Impor Massal
* **FR-31 [P0]**: Daftar pemantauan MoU aktif dengan tab status: *Aktif*, *Segera Berakhir (≤ 90 hari)*, *Kedaluwarsa*, dan *Dibatalkan*.
* **FR-32 [P0]**: Pembaruan status otomatis: MoU berubah menjadi *Kedaluwarsa* secara otomatis saat tanggal berakhir terlewati.
* **FR-33 [P0]**: Indikator visual progres sisa masa berlaku dengan palet status berjenjang (Aman, Perhatian, Kritis, Kedaluwarsa) dilengkapi teks keterangan hari.
* **FR-34 [P0]**: **Modul Impor Massal Excel/CSV**: Fitur unggah spreadsheet untuk migrasi data MoU eksisting yang memvalidasi kolom mitra, nomor MoU, tanggal berlaku, dan unit pengusung sebelum commit ke database.
* **FR-35 [P0]**: Pengelolaan klausul *Auto-Renewal* dan penghitungan batas waktu sanggah (*notice period*).
* **FR-36 [P1]**: Fitur perpanjangan terhubung yang menduplikasi metadata MoU induk ke alur proses baru.
* **FR-37 [P1]**: Tagging standar akreditasi RSUD (misal: STARKES - KPS/Pendidikan, TKRS, KKS) untuk kebutuhan pengelompokan berkas akreditasi.
* **FR-38 [P2]**: Ekspor laporan daftar MoU aktif dan riwayat ke format Excel dan PDF terformat rapi.

### 7.5 Pengingat, Notifikasi & Eskalasi
* **FR-40 [P0]**: Scheduler harian otomatis (`tala:check-expiry`) untuk memeriksa MoU yang mendekati jatuh tempo.
* **FR-41 [P0]**: Pengiriman notifikasi ke 4 kanal: Notifikasi Internal Sistem, Email (SMTP), Telegram Bot, dan WhatsApp Gateway.
* **FR-42 [P0]**: Notifikasi perpindahan tahap ke pihak yang berwenang menindaklanjuti pada tahap berikutnya.
* **FR-43 [P0]**: Log pengiriman notifikasi terperinci (waktu, penerima, kanal, status sukses/gagal, pesan error) yang dapat dipantau Admin.
* **FR-44 [P1]**: Pengaturan ambang hari pengingat (bawaan: H-180, 90, 60, 30, 14, 7, Hari-H) dan matriks peran penerima notifikasi.
* **FR-45 [P1]**: Notifikasi eskalasi berjenjang untuk MoU tertahan (>14 hari ke PIC, >21 hari ke Pimpinan).
* **FR-46 [P1]**: **Executive Digest Mingguan**: Pengiriman pesan ringkasan mingguan otomatis setiap hari Senin pukul 08.00 WIB kepada Pimpinan RSUD.

### 7.6 Dashboard, Audit Trail & Pengaturan
* **FR-50 [P0]**: Dashboard utama dengan kartu ringkasan eksekutif (Total MoU Proses, MoU Aktif, Segera Berakhir, Kedaluwarsa).
* **FR-51 [P0]**: Widget dashboard interaktif: Sebaran per tahap proses, daftar "Menunggu Tindakan Anda", daftar MoU kritis akan berakhir, dan linimasa aktivitas terkini.
* **FR-52 [P0]**: Audit Trail komprehensif mencatat setiap aktivitas krusial (login, perubahan tahap, unggah/unduh berkas, pembatalan, modifikasi pengguna) lengkap dengan data user, timestamp, dan IP address.
* **FR-53 [P0]**: Pusat notifikasi web (header bell icon) dengan penanda belum dibaca dan aksi cepat menuju dokumen terkait.
* **FR-54 [P1]**: Grafik proyeksi jumlah MoU yang akan berakhir per bulan dalam kurun waktu 12 bulan ke depan.

---

## 8. Spesifikasi Sistem Pengingat & Notifikasi

### 8.1 Pemicu Notifikasi (*Triggers*)
1. **Masa Berlaku MoU**: Default H-180, H-90, H-60, H-30, H-14, H-7, dan Hari-H Kedaluwarsa. Pengingat dikirim tepat 1 kali per ambang per tanggal berakhir.
2. **Klausul Auto-Renewal**: Pengingat dikirim menjelang batas akhir masa sanggah (*Notice Period*), misal H-14 sebelum batas pengajuan penolakan berakhir.
3. **Perpindahan Tahap**: Diterima langsung oleh aktor penanggung jawab tahap berikutnya beserta PIC Unit Pengusung.
4. **MoU Tertahan (*Bottleneck*)**: Peringatan hari ke-14 ke PIC tahap, eskalasi hari ke-21 ke Pimpinan/Kabag.
5. **Executive Digest Mingguan**: Setiap Senin pukul 08.00 WIB memuat rekapitulasi status kerja sama.

### 8.2 Matriks Kanal & Penerima Notifikasi

| Peristiwa | Notifikasi Web | Email | Telegram | WhatsApp | Penerima Default |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **MoU Baru Ditugaskan** | ✓ | ✓ | ✓ | ✓ | PIC Tahap Baru, PIC Unit |
| **Tahap Dikembalikan** | ✓ | ✓ | ✓ | ✓ | Pelaku Tahap Sebelumnya, PIC |
| **Pengingat Masa Berlaku (H-180 s/d H-30)** | ✓ | ✓ | ✓ | ✓ | Humas, Unit Pengusung, Legal |
| **Masa Berlaku Kritis (H-14 s/d Hari-H)** | ✓ | ✓ | ✓ | ✓ | Humas, Unit Pengusung, Legal, Pimpinan |
| **MoU Tertahan (Hari ke-14)** | ✓ | ✓ | ✓ | ✓ | PIC Tahap Aktif |
| **Eskalasi Tertahan (Hari ke-21)** | ✓ | ✓ | — | ✓ | Pimpinan, Kepala Bagian |
| **Executive Digest Mingguan** | — | ✓ | — | ✓ | Direktur, Wadir, Kepala Bagian |

### 8.3 Format Pesan Standar
* **Judul/Header Jelas**: Memuat tingkat urgensi (contoh: `[SEGERA BERAKHIR - H-30]`, `[ESKALASI TAHAP TERTAHAN]`).
* **Informasi Kunci**: Judul MoU, Nama Mitra, Nomor Resmi MoU, Tanggal Jatuh Tempo, Unit Pengusung, dan Sisa Hari.
* **Call to Action (CTA)**: Tautan langsung (*Direct Link*) menuju halaman detail MoU di aplikasi SI TALA.

---

## 9. Struktur Model Data Ringkas

```mermaid
erDiagram
    DEPARTMENT ||--o{ AGREEMENT : "mengusulkan"
    PARTNER ||--o{ AGREEMENT : "bermitra"
    PARTNER_CATEGORY ||--o{ REQUIREMENT_TEMPLATE : "memiliki"
    AGREEMENT ||--o{ AGREEMENT_REQUIREMENT : "memerlukan"
    AGREEMENT ||--o{ AGREEMENT_DOCUMENT : "menyimpan"
    AGREEMENT ||--o{ AGREEMENT_STAGE_LOG : "mencatat_tahap"
    AGREEMENT ||--o{ AGREEMENT_COMMENT : "memiliki_diskusi"
    AGREEMENT ||--o{ REMINDER_LOG : "mencatat_reminder"
    USER ||--o{ NOTIFICATION_LOG : "menerima"
    USER ||--o{ ACTIVITY_LOG : "melakukan"
```

### Entitas Utama
1. **User**: `id`, `name`, `email`, `password`, `role` (admin, humas, legal, pimpinan, unit), `department_id`, `phone_wa`, `telegram_chat_id`, `channels_config`, `is_active`.
2. **Department (Unit Kerja)**: `id`, `name`, `code`, `head_name`, `is_active`.
3. **Partner (Mitra)**: `id`, `category` (pendidikan, faskes, vendor, pemerintah), `name`, `address`, `pic_name`, `pic_phone`, `pic_email`, `status`.
4. **RequirementTemplate**: `id`, `partner_category`, `document_name`, `is_mandatory`, `description`.
5. **Agreement (MoU)**: `id`, `reference_no` (TALA-2026-xxxx), `official_no`, `title`, `partner_id`, `department_id`, `category`, `stage` (1 s/d 6), `status` (proses, aktif, kedaluwarsa, batal), `pic_user_id`, `start_date`, `end_date`, `is_auto_renewal`, `notice_period_days`, `accreditation_tag`, `cancellation_reason`, `renewal_of_id`.
6. **AgreementRequirement**: `id`, `agreement_id`, `title`, `is_fulfilled`, `fulfilled_at`, `fulfilled_by_id`, `notes`.
7. **AgreementDocument**: `id`, `agreement_id`, `category` (persyaratan, draft_awal, draft_akhir, signed_mou, lainnya), `title`, `file_path`, `file_name`, `file_size`, `mime_type`, `version`, `uploaded_by_id`.
8. **AgreementStageLog**: `id`, `agreement_id`, `from_stage`, `to_stage`, `action` (lanjut, kembali, selesai, batal), `actor_id`, `notes`, `created_at`.
9. **AgreementComment**: `id`, `agreement_id`, `user_id`, `comment_text`, `created_at`.
10. **ReminderLog**: `id`, `agreement_id`, `reminder_type` (expiry, notice_period, stalled), `threshold_days`, `sent_at`.
11. **NotificationLog**: `id`, `user_id`, `channel` (internal, email, wa, telegram), `subject`, `status` (success, failed), `error_message`, `sent_at`.
12. **ActivityLog**: `id`, `user_id`, `action`, `subject_type`, `subject_id`, `ip_address`, `user_agent`, `details`, `created_at`.
13. **Setting**: `id`, `key`, `value`, `description`.

---

## 10. Desain Antarmuka dan Pengalaman Pengguna (UI/UX)

* **Prinsip Utama**:
  1. *Action-Oriented*: Pengguna langsung paham aksi apa yang ditunggu dari dirinya begitu masuk ke sistem.
  2. *Scan-Friendly*: Status tahapan, tingkat kedaluwarsa, dan hambatan dokumen terbaca sekilas melalui tata visual kontras dan lencana berwarna.
  3. *Secure & Seamless*: Peninjauan dokumen menggunakan PDF Viewer modal tanpa memaksa unduh file ke drive lokal pengguna.
* **Palet Warna & Tipografi**:
  * *Warna Merek*: Hijau Teal Medis Elegan (`#0f766e` / `#115e59`) dipadukan dengan latar belakang abu netral hangat.
  * *Tingkat Kritis Masa Berlaku*:
    * **Aman (> 90 hari)**: Hijau / Emerald
    * **Perhatian (31 - 90 hari)**: Biru / Cyan
    * **Segera Berakhir (8 - 30 hari)**: Kuning Amber
    * **Kritis (≤ 7 hari)**: Jingga / Merah menyala
    * **Kedaluwarsa**: Abu Gelap / Neutral dengan strikethrough badge
  * *Tipografi*: **Plus Jakarta Sans** (bersih, modern, dan mudah dibaca pada dokumen birokrasi/hukum).
* **Layar Kunci**:
  1. *Dashboard*: Statistik kartu metrik, diagram sebaran tahap, daftar *"Tugas Menunggu Anda"*, grafik proyeksi kedaluwarsa bulanan.
  2. *Papan Alur (Kanban Board)*: Kolom dinamis 6 tahap, kartu MoU memuat nama mitra, unit pengusung, durasi tertahan, dan penanda warning merah jika > 14 hari.
  3. *Halaman Detail MoU*: Stepper visual interaktif di bagian atas; layout 2 kolom (Kolom kiri tab: Ringkasan, Persyaratan, Dokumen, Diskusi, Riwayat; Kolom kanan: Panel Aksi & Penjelasan Gate Hambatan).
  4. *Modal In-App PDF Viewer*: Tampilan peninjau berkas instan dengan fitur zoom, navigasi halaman, dan tombol cetak terkendali.
  5. *Modul Impor Spreadsheet*: Antarmuka unggah file Excel dilengkapi validasi preview tabel sebelum dieksekusi masuk ke database.

---

## 11. Kebutuhan Non-Fungsional

* **Keamanan Dokumen & Akses**:
  * Seluruh file MoU disimpan di direktori privat lokal (`storage/app/private/agreements/...`), bukan di `public/storage`.
  * Akses unduh dan preview berkas wajib melalui route otorisasi controller yang memvalidasi hak akses peran (Laravel Policy).
  * Enkripsi kata sandi menggunakan standar Bcrypt / Argon2ID.
  * Perlindungan CSRF token pada setiap form dan pembatasan frekuensi percobaan request (*rate limiting*).
* **Kepatuhan Privasi Data**:
  * Memenuhi kaidah UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (PDP) terkait identitas penandatangan dan kontak mitra.
  * Kredensial rahasia (SMTP password, Token Bot Telegram, API Key WhatsApp) wajib dikelola via file `.env`.
* **Performa & Keandalan**:
  * Response time pemuatan halaman utama < 1.5 detik pada beban rata-rata operasional RSUD.
  * Seluruh pengiriman notifikasi eksternal (Email, WA, Telegram) dieksekusi di latar belakang melalui antrean (*Database Queue Worker*).
  * Toleransi pemulihan kegagalan: jika server mati saat jadwal pengingat pukul 07.00 WIB, saat scheduler aktif kembali ambang yang terlewat tetap dikirimkan.
* **Audit Trail Tak Terhapuskan**:
  * Log aktivitas tersimpan di tabel khusus yang tidak memiliki fitur edit/delete di sisi antarmuka pengguna.
* **Kompatibilitas Perangkat**:
  * Responsif optimal pada layar Desktop/Laptop (resolusi ≥ 1366x768) dan Tablet/Smartphone (iOS Safari & Android Chrome).

---

## 12. Arsitektur dan Tumpukan Teknologi

| Lapisan | Pilihan Teknologi | Keterangan & Rationale |
| :--- | :--- | :--- |
| **Framework Backend** | **Laravel 11 / 12** (PHP 8.3+) | Ekosistem matang, dukungan Eloquent ORM, Queue, Scheduler, dan Policy tangguh |
| **Bahasa Pemrograman** | **PHP 8.3+** | Performa tinggi, fitur modern typing, native pada server Laragon / Linux |
| **Basis Data** | **MySQL 8.0 / MariaDB 10.6+** | Standar database relasional RSUD, mendukung JSON field dan soft deletes |
| **Antarmuka (Frontend)** | **Blade + Tailwind CSS + Alpine.js** | Arsitektur Server-Rendered yang ringan, reaktif, cepat dikembangkan dan mudah dirawat tim IT internal |
| **Asset Bundler** | **Vite** | Kompilasi cepat aset CSS & JS |
| **Penanganan Antrean** | **Laravel Database Queue Worker** | Andal untuk pengiriman notifikasi asinkron tanpa ketergantungan Redis di awal |
| **Penjadwal Tugas** | **Laravel Scheduler (Cron)** | Menjalankan perintah evaluasi masa berlaku harian `php artisan tala:check-expiry` |
| **Penyimpanan Berkas** | **Local Private Disk** | Keamanan maksimal; siap dimigrasi ke MinIO / S3 bila kapasitas membesar |
| **Integrasi Eksternal** | SMTP RSUD, Telegram Bot API, WhatsApp API Adapter (Fonnte / Cloud API) | Multi-kanal pengingat dengan adapter pola *fallback* |

---

## 13. Rencana Rilis dan Tahapan Pengembangan (10 Minggu)

| Sprint | Durasi | Fokus Pengembangan | Keluaran Utama |
| :---: | :---: | :--- | :--- |
| **Sprint 0** | Minggu 1 | Finalisasi kebutuhan, master data mitra, pengumpulan template berkas | PRD v1.1 disetujui, skema basis data |
| **Sprint 1** | Minggu 2–3 | Fondasi sistem: Autentikasi, RBAC, Layout Tailwind/Alpine, Unit Kerja, Master Mitra | User login, master unit, master mitra |
| **Sprint 2** | Minggu 4–5 | Siklus 6 Tahap MoU: Form inisiasi, Gate checklist dinamis, Upload berkas, In-App PDF Viewer | Alur pengajuan s/d penandatanganan berjalan |
| **Sprint 3** | Minggu 6 | MoU Aktif, Impor Massal Excel, Klausul Auto-Renewal, Dashboard & Kanban | Manajemen MoU berlaku & migrasi data lama |
| **Sprint 4** | Minggu 7–8 | Notifikasi Multi-Kanal: Scheduler harian, Bot Telegram, WhatsApp, Email, Log Pengiriman, Eskalasi | Notifikasi end-to-end teruji |
| **Sprint 5** | Minggu 9 | Uji Coba Pengguna (UAT), migrasi berkas nyata, perbaikan celah keamanan & performa | Sistem lolos verifikasi fungsi |
| **Sprint 6** | Minggu 10 | Pelatihan staf per peran, panduan operasional, Go-Live Fase 1 | SI TALA aktif digunakan di RSUD Sidawangi |

---

## 14. Kriteria Penerimaan Utama (*Acceptance Criteria*)

1. **Gate Checklist Persyaratan**: Humas tidak dapat memajukan proses ke Tahap 3 (Drafting Awal) apabila masih terdapat item checklist wajib yang belum dicentang/dipenuhi. Sistem harus menampilkan pesan instruksi jelas mengenai item yang kurang.
2. **Kepatuhan Otorisasi Role**: Pengguna dengan peran Pimpinan atau Unit Pengusung yang mencoba mengakses URL pembuatan/penghapusan konfigurasi sistem secara sengaja akan dihadang respons status `403 Forbidden`.
3. **Penyelesaian Tahap 5 Wajib Berkas TTD**: Form penyelesaian tanda tangan menolak penyimpanan jika berkas PDF scan tanda tangan basah belum diunggah.
4. **Keberhasilan Impor Massal Excel**: Admin dapat mengunggah berkas Excel berisi 50 data MoU eksisting; sistem memetakan mitra yang cocok, membuat data baru yang belum ada, dan seluruh tanggal jatuh tempo terhitung akurat.
5. **Keandalan In-App PDF Preview**: Dokumen PDF perjanjian dapat dibuka langsung di modal browser oleh user yang memiliki izin, tanpa membuat file dapat diakses secara publik via link terbuka.
6. **Ketahanan Kanal Pengingat**: Apabila integrasi WhatsApp atau Telegram mengalami *timeout/error*, sistem tetap mengirimkan notifikasi Email dan Notifikasi Internal, serta mencatat status error kanal tersebut ke `notification_logs`.
7. **Deteksi Otomatis MoU Kedaluwarsa**: Tepat pada pukul 07.01 WIB di hari setelah tanggal berakhir lewat, status MoU di sistem otomatis beralih menjadi *Kedaluwarsa* tanpa intervensi manual.
8. **Kewajiban Alasan Pengembalian Tahap**: Menekan tombol "Kembalikan Tahap" tanpa mengetik catatan alasan pada modal dialog akan diblokir oleh validasi antarmuka dan backend.

---

## 15. Manajemen Risiko dan Mitigasi

| # | Potensi Risiko | Tingkat | Rencana Mitigasi |
| :--- | :--- | :---: | :--- |
| **R1** | Resistensi staf internal yang terbiasa memakai chat manual | Sedang | Kebijakan Direktur bahwa usulan kerja sama hanya dilayani melalui SI TALA; pelatihan intensif per unit. |
| **R2** | Nomor WhatsApp pengirim terblokir karena broadcast massal | Tinggi | Gunakan WhatsApp Gateway resmi / penyedia teruji (Fonnte/WA Cloud API), batasi interval pesan via antrean queue, jadwalkan pengiriman bertahap. |
| **R3** | Kebocoran berkas perjanjian penting ke pihak yang tidak berhak | Tinggi | Simpan berkas di direktori privat non-publik, terapkan otorisasi middleware ketat, catat log setiap aksi pengunduhan. |
| **R4** | Cron scheduler server mati dan pengingat terlewat | Sedang | Pantau worker dengan Supervisor; query pengingat dirancang cerdas memeriksa rentang tanggal terlewat (*catch-up missed threshold*). |
| **R5** | Format data lama di Excel tidak seragam saat impor awal | Sedang | Sediakan template baku Excel yang dapat diunduh, lengkapi dengan validasi preview error sebelum data disimpan ke database. |

---

## 16. Pertanyaan Terbuka & Keputusan Pra-Sprint 1

* [x] **Format Nomor Registrasi Internal**: Disepakati format baku otomatis `TALA/{TAHUN}/{NOMOR_URUT}` (contoh: `TALA/2026/0001`).
* [ ] **Akun WhatsApp Gateway**: Memutuskan apakah menggunakan nomor khusus Humas RSUD via Fonnte atau mendaftar nomor korporat resmi WhatsApp Cloud API.
* [ ] **Konfigurasi Akun SMTP**: Menyediakan kredensial akun email resmi RSUD Sidawangi (`humas@rsudsidawangi.id` atau sejenisnya) untuk pengiriman notifikasi.
* [ ] **Format Penomoran Resmi MoU Rumah Sakit**: Mengonfirmasi apakah nomor resmi MoU memiliki format seragam dari RSUD atau mengikuti format pihak mitra penandatangan pertama.
* [ ] **Daftar Unit Kerja Pengusung**: Mengumpulkan daftar nama bidang, subbag, dan instalasi di RSUD Sidawangi yang aktif menjalin kemitraan.

---

## 17. Peta Jalan Pengembangan Lanjutan (Pasca Fase 1)

* **Fase 2 (Tata Kelola PKS & Lanjutan)**:
  * Pengelolaan Perjanjian Kerja Sama (PKS) teknis turunan dari MoU induk.
  * Tautan unggah mandiri berkas persyaratan mitra eksternal (*Magic Link Upload*).
  * Formulir evaluasi kepuasan kerja sama berkala sebelum proses perpanjangan disetujui.
  * Modul laporan analitik dan ekspor rekapitulasi untuk kesiapan Akreditasi Rumah Sakit (STARKES).
* **Fase 3 (Integrasi Digital & Keamanan)**:
  * Integrasi Tanda Tangan Elektronik (TTE) tersertifikasi kerja sama dengan BSrE / Balai Sertifikasi Elektronik BSSN.
  * Single Sign-On (SSO) akun pegawai RSUD.
* **Fase 4 (Interoperabilitas Layanan)**:
  * Integrasi data mitra rujukan dan asuransi ke dalam SIMRS RSUD Sidawangi.

---

## Lampiran: Glosarium Istilah

* **MoU (*Memorandum of Understanding*)**: Nota kesepahaman bersama antara RSUD Sidawangi dengan pihak mitra mengenai komitmen kerja sama umum.
* **PKS (*Perjanjian Kerja Sama*)**: Dokumen perjanjian operasional teknis turunan dari MoU yang memuat hak dan kewajiban rinci.
* **Unit Pengusung**: Bidang, Bagian, atau Instalasi di lingkungan RSUD Sidawangi yang menginisiasi atau menjadi pelaksana teknis kerja sama (misal: Bagian Diklat, Bidang Pelayanan Medis).
* **Gate**: Syarat kelengkapan mutlak yang wajib dipenuhi sebelum suatu MoU diizinkan berpindah ke tahapan berikutnya.
* **Auto-Renewal**: Klausul perpanjangan otomatis masa berlaku perjanjian apabila tidak ada surat penolakan/keberatan dari salah satu pihak.
* **Notice Period**: Batas waktu minimal pemberitahuan sebelum masa berlaku perjanjian habis (biasanya 30, 60, atau 90 hari) untuk menyatakan perpanjangan atau pengakhiran.
* **In-App Viewer**: Fitur penampil berkas digital (PDF) langsung di dalam antarmuka web tanpa memerlukan aplikasi pihak ketiga atau unduhan berkas.
# Panduan Kontribusi Pengembang (Contributing Guidelines)

Terima kasih atas ketertarikan Anda untuk berkontribusi dalam pengembangan **SI TALA (Sistem Informasi Tata Kelola Kerja Sama) RSUD Sidawangi Provinsi Jawa Barat**.

Panduan ini bertujuan menjaga konsistensi arsitektur kode, standar keamanan rumah sakit daerah, dan kualitas perangkat lunak.

---

## 🛠️ Standar Kode & Arsitektur

1. **Gaya Penulisan Kode:**
   - Ikuti standar **PSR-12** (PHP Standards Recommendation).
   - Gunakan *Type Hinting* yang ketat (*Strict Types*) pada setiap argumen fungsi dan nilai balik (*return type*).
2. **Prinsip Arsitektur Laravel:**
   - Gunakan pendekatan **Thin Controllers, Fat Services/Models**. Logika bisnis kompleks (seperti kalkulasi reporting, penanganan dokumen privat, dsb.) diletakkan di dalam direktori `app/Services/`.
   - Manfaatkan **Laravel Policy** untuk setiap verifikasi otorisasi hak akses (RBAC). Jangan meletakkan logika pengecekan peran yang rumit langsung di dalam tampilan Blade.
   - Gunakan **Eloquent Relationships** dan **Eager Loading** (`with([...])`) untuk mencegah masalah *N+1 query*.
3. **Penyimpanan Dokumen:**
   - Dokumen privat perjanjian **TIDAK BOLEH** disimpan di direktori `public/` atau storage publik. Seluruh berkas wajib menggunakan disk `'local'` (`storage/app/private/`) dan diakses melalui *Secure Stream Controller* yang diaudit.

---

## 🌿 Alur Kerja Git & Penamaan Branch

1. Buat branch baru dari `master`:
   - Fitur baru: `feat/nama-fitur` (contoh: `feat/starkes-indicators`)
   - Perbaikan bug: `fix/nama-bug` (contoh: `fix/pdf-preview-stream`)
   - Refactor / Peningkatan: `refactor/nama-modul`
   - Dokumentasi: `docs/nama-topik`
2. Tulis pesan commit berformat **Conventional Commits**:
   - `feat: ...`
   - `fix: ...`
   - `refactor: ...`
   - `test: ...`
   - `docs: ...`

---

## 🧪 Validasi Pengujian Mandiri

Sebelum mengajukan *Pull Request* (PR), pastikan Anda telah menjalankan seluruh tes otomatis dan lulus tanpa galat:

```bash
# Jalankan seluruh tes
php artisan test

# Periksa status linting / syntax
php -l app/**/*.php
```

---

## 🔒 Kebijakan Keamanan

Jika Anda menemukan potensi kerentanan keamanan (*security vulnerability*), jangan laporkan melalui issue publik di GitHub. Silakan ikuti tata cara pelaporan pada [SECURITY.md](SECURITY.md).

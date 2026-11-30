# Panduan Deploy SI TALA ke Subdomain Hostinger (via GitHub + SSH)

Panduan ini menjelaskan langkah-langkah men-deploy aplikasi **SI TALA (Laravel 13 / PHP 8.3+)** ke subdomain di **Hostinger (hPanel)** menggunakan **GitHub + SSH** secara aman, dengan memisahkan kode sumber, `.env`, dan dokumen privat (`storage/app/private/`) di luar folder publik web.

---

## 1. Prasyarat Hosting & Lingkungan

Sebelum memulai di Hostinger hPanel, pastikan hal berikut terpenuhi:

1. **Versi PHP di Hostinger:** Pilih **PHP 8.3** atau **PHP 8.4** (sesuai `composer.json` yang mensyaratkan `"php": "^8.3"` untuk Laravel 13).
   - Di hPanel: **Website → Dashboard → Advanced → PHP Configuration** → pilih **PHP 8.3** (atau **8.4**).
   - Pastikan ekstensi PHP aktif: `pdo_mysql`, `mbstring`, `openssl`, `xml`, `bcmath`, `fileinfo`, `gd`, `zip`, `curl`.
2. **Akses SSH:** Paket Web Hosting Hostinger (Premium/Business/Cloud) menyediakan akses SSH.
   - Di hPanel: **Website → Dashboard → Advanced → SSH Access** → catat **SSH IP/Host**, **Port** (umumnya `65002`), dan **Username** (format seperti `u123456789`).
3. **Database MySQL:**
   - Di hPanel: **Databases → Management** → buat database baru (misal `u123456789_sitala`) dan user database beserta password yang kuat. Catat **Database Name**, **Username**, **Password**, dan **Host** (biasanya `localhost` atau `127.0.0.1`).
4. **Subdomain:**
   - Di hPanel: **Domains → Subdomains** → buat subdomain, misalnya `sitala.domainanda.com`.
   - Aktifkan SSL gratis (**Security → SSL**) untuk subdomain tersebut agar selalu diakses lewat `https://`.

---

## 2. Arsitektur Folder yang Aman di Hostinger

Jangan pernah menaruh folder `.env`, `vendor/`, atau `storage/app/private/` langsung di dalam `public_html`. Gunakan struktur berikut:

- **Kode Aplikasi Laravel:** `/home/u123456789/apps/sitala`
- **Folder Publik Subdomain (hPanel):** `/home/u123456789/domains/domainanda.com/public_html/sitala` *(atau sesuai path dokumen root subdomain yang tampil di hPanel)* → diarahkan melalui **symlink** ke `/home/u123456789/apps/sitala/public`.

Dengan pola ini:
- File `.env` dan dokumen MoU/PKS privat (`storage/app/private/`) tidak dapat diakses langsung melalui URL browser.
- `git pull` di masa depan berjalan bersih tanpa konflik file publik.

---

## 3. Langkah Deploy Pertama Kali via SSH

Masuk ke server Hostinger melalui terminal lokal (PowerShell / Terminal / PuTTY):

```bash
ssh -p 65002 u123456789@IP_HOSTINGER_ANDA
```

### A. Cek Versi PHP CLI & Composer di Server
Pastikan `php -v` di SSH juga minimal **8.3** (jika default CLI masih 8.1/8.2, gunakan path binary PHP 8.3/8.4 Hostinger seperti `/opt/alt/php83/usr/bin/php` atau `/usr/bin/php8.3`):

```bash
php -v
composer -V
```

### B. Clone Repositori dari GitHub
```bash
mkdir -p ~/apps
cd ~/apps
git clone https://github.com/okiwinarto/sitala.git sitala
cd ~/apps/sitala
```

> **Catatan jika repositori bersifat Private:** Buat SSH key di Hostinger (`ssh-keygen -t ed25519`), tambahkan public key (`~/.ssh/id_ed25519.pub`) ke **GitHub Repo → Settings → Deploy Keys**, lalu clone menggunakan URL SSH: `git clone git@github.com:okiwinarto/sitala.git sitala`.

### C. Instal Dependensi PHP Produksi
Aset frontend Vite (`public/build/`) sudah dikompilasi dan ikut tersedia di repositori, sehingga Anda **tidak perlu** menjalankan `npm install` / `npm run build` di server Hostinger.

```bash
composer install --no-dev --optimize-autoloader --no-interaction --no-scripts
php artisan package:discover --ansi
```
> **Catatan Hostinger (`proc_open`):** Shared hosting Hostinger menonaktifkan `proc_open`, sehingga `--no-scripts` mencegah error pada hook penutup Composer lalu `package:discover` dijalankan langsung.

### D. Konfigurasi `.env` Produksi
Salin `.env.example` menjadi `.env`:

```bash
cp .env.example .env
nano .env
```

Sesuaikan nilai berikut pada `.env` (jangan gunakan mode debug di produksi):

```env
APP_NAME="SI TALA RSD Sidawangi"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_TIMEZONE=Asia/Jakarta
APP_URL=https://sitala.domainanda.com

APP_LOCALE=id
APP_FALLBACK_LOCALE=id

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u123456789_sitala
DB_USERNAME=u123456789_sitala_user
DB_PASSWORD=ISI_PASSWORD_DB_KUAT
DB_TIMEZONE="+07:00"

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN=sitala.domainanda.com

QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=sitala@domainanda.com
MAIL_PASSWORD=ISI_PASSWORD_EMAIL
MAIL_TIMEOUT=10
MAIL_FROM_ADDRESS="sitala@domainanda.com"
MAIL_FROM_NAME="${APP_NAME}"

# Di Hostinger biasanya traffic melewati proxy/LiteSpeed/Cloudflare
TRUSTED_PROXIES=*
```

> **Keamanan Token & Kredensial:** Jika mengaktifkan notifikasi Telegram/WhatsApp lewat `.env` atau menu Pengaturan aplikasi, pastikan token memiliki izin seminimal mungkin dan jangan pernah membagikan isi `.env`. Jika memakai bot Telegram interaktif di masa depan, terapkan pembatasan *sender allowlist* (`ALLOWED_TELEGRAM_USER_IDS`).

### E. Generate Key, Migrasi Database, Storage Link, dan Cache
```bash
php artisan key:generate
php artisan migrate --force
```

Jika ingin mengisi data awal master (unit kerja, template persyaratan, dan akun awal):

```bash
php artisan db:seed --force
```

> **WAJIB setelah seeding di produksi:** Segera login sebagai Super Admin (`admin@rsudsidawangi.id` / `password`), **ubah seluruh kata sandi akun bawaan** (admin, humas, legal, direktur, unit) atau nonaktifkan akun demo yang tidak dipakai!

Lanjutkan dengan storage link, permission folder, dan optimasi cache:

```bash
php artisan storage:link
chmod -R 775 storage bootstrap/cache
php artisan optimize
```

### F. Arahkan Document Root Subdomain ke `~/apps/sitala/public`
Periksa terlebih dahulu path folder subdomain yang dibuat hPanel (umumnya di `~/domains/domainanda.com/public_html/sitala` atau `~/public_html/sitala`):

```bash
ls -la ~/domains/domainanda.com/public_html/
```

Jika folder tujuan masih kosong (hanya berisi `default.php` bawaan Hostinger), hapus folder tersebut lalu buat *symlink* ke `~/apps/sitala/public`:

```bash
# Contoh jika document root subdomain berada di ~/domains/domainanda.com/public_html/sitala
rm -rf ~/domains/domainanda.com/public_html/sitala
ln -s ~/apps/sitala/public ~/domains/domainanda.com/public_html/sitala
```

Setelah itu buka `https://sitala.domainanda.com` di browser dan pastikan halaman login SI TALA tampil dengan gaya CSS/JS penuh (tidak berantakan).

---

## 4. Konfigurasi Cron Jobs di Hostinger (Scheduler & Queue Worker)

SI TALA memiliki dua tugas latar belakang penting:
1. **Scheduler (`schedule:run`)** untuk pengecekan otomatis MoU H-90/H-60/H-30 dan ringkasan mingguan.
2. **Queue Worker (`queue:work`)** untuk mengirim notifikasi Email, Telegram, dan WhatsApp secara asinkron.

Di **hPanel → Advanced → Cron Jobs**, tambahkan cron job berikut dengan tipe **Custom** (ganti `u123456789` dan path `php` sesuai server Anda). Karena Hostinger menonaktifkan `proc_open`, jalankan masing-masing perintah Artisan langsung tanpa `schedule:run`:

1. **Pemeriksaan Kedaluwarsa Harian (setiap hari pukul `07:00` → `0 7 * * *`):**
   ```bash
   /usr/bin/php /home/u123456789/apps/sitala/artisan tala:check-expiry >> /dev/null 2>&1
   ```
2. **Ringkasan Mingguan (setiap Senin pukul `08:00` → `0 8 * * 1`):**
   ```bash
   /usr/bin/php /home/u123456789/apps/sitala/artisan tala:send-weekly-digest >> /dev/null 2>&1
   ```
3. **Queue Worker Shared-Hosting Safe (setiap menit `* * * * *`):**
   ```bash
   /usr/bin/php /home/u123456789/apps/sitala/artisan queue:work database --stop-when-empty --tries=3 --backoff=10 >> /dev/null 2>&1
   ```

> **Tips:** Opsi `--stop-when-empty` aman untuk shared hosting karena worker akan berhenti otomatis setelah antrean kosong sehingga tidak menumpuk proses PHP di memori.

---

## 5. Cara Update Aplikasi di Masa Depan

Setiap kali ada pembaruan kode yang sudah di-push ke `master` di GitHub, cukup jalankan lewat SSH:

```bash
cd ~/apps/sitala
php artisan down
git pull origin master
composer install --no-dev --optimize-autoloader --no-interaction --no-scripts
php artisan package:discover --ansi
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
php artisan up
```

---

## 6. Checklist Keamanan Setelah Live

- [ ] `https://sitala.domainanda.com/.env` mengembalikan `403` atau `404` (tidak dapat diunduh).
- [ ] `APP_DEBUG=false` dan `APP_ENV=production` aktif di `.env`.
- [ ] Kredensial demo (`password`) sudah diganti seluruhnya.
- [ ] Dokumen PDF MoU/PKS hanya bisa dibuka setelah login (via stream controller privat) dan tidak dapat diakses langsung lewat URL statis.
- [ ] Website utama dapat menambahkan tautan menu/tombol langsung menuju `https://sitala.domainanda.com`.

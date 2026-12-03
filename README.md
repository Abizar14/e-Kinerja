# e-Kinerja Puskesmas

Aplikasi web internal untuk mengelola **SPM**, **PKP**, **Indikator Mutu**, dan **BOK**
di satu puskesmas. Dipakai oleh pegawai puskesmas, Kepala Puskesmas, dan Dinkes
(hanya melihat).

> **Status: Fase 0 dan Fase 1 selesai.** Data master, pengisian capaian bulanan,
> verifikasi, rekap SPM dan indikator mutu, serta impor angka dari Excel sudah jalan.
> PKP, minilokakarya, BOK, dan pendapatan dibangun pada Fase 2–3 (menunya masih
> membuka halaman "Dibangun di Fase x"). Checklist lengkap dan daftar uji ada di
> [`docs/PROGRES.md`](docs/PROGRES.md).

Aplikasi ini **tidak menyimpan data pasien perorangan**. Tidak ada kolom nama
pasien maupun NIK; seluruh angka bersifat agregat.

---

## Daftar isi

1. [Kebutuhan server](#1-kebutuhan-server)
2. [Pemasangan di server Pemda](#2-pemasangan-di-server-pemda)
3. [Konfigurasi web server](#3-konfigurasi-web-server)
4. [Urutan kerja Admin setelah terpasang](#4-urutan-kerja-admin-setelah-terpasang)
5. [Backup harian](#5-backup-harian)
6. [Peran dan hak akses](#6-peran-dan-hak-akses)
7. [Catatan teknis](#7-catatan-teknis)
8. [Pengembangan dan pengujian](#8-pengembangan-dan-pengujian)
9. [Pemeliharaan dan masalah umum](#9-pemeliharaan-dan-masalah-umum)

---

## 1. Kebutuhan server

| Kebutuhan | Versi minimal | Catatan |
|---|---|---|
| Sistem operasi | Linux (Ubuntu 22.04 / Debian 12 / RHEL 9) | |
| PHP | 8.2 | 8.3 juga didukung |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `curl` | Hampir semua sudah ada di paket `php-fpm` bawaan |
| MySQL atau MariaDB | MySQL 8.0 / MariaDB 10.6 | |
| Composer | 2.x | |
| Node.js + npm | Node 20 LTS | Hanya dibutuhkan saat memasang/memperbarui, untuk membangun CSS dan JS |
| Web server | Nginx atau Apache | Diarahkan ke folder `public/` |
| HTTPS | Wajib | Sertifikat Pemda atau Let's Encrypt |

Perkiraan kebutuhan sumber daya: 1 vCPU, RAM 1 GB, disk 5 GB sudah cukup untuk
66 pengguna.

---

## 2. Pemasangan di server Pemda

Contoh di bawah memakai subdomain `ekinerja.contoh-pemda.go.id` dan folder
`/var/www/ekinerja`. Sesuaikan dengan milik Anda.

### 2.1. Siapkan basis data

```bash
sudo mysql -u root -p
```

```sql
CREATE DATABASE ekinerja CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ekinerja'@'127.0.0.1' IDENTIFIED BY 'ganti_dengan_sandi_kuat';
GRANT ALL PRIVILEGES ON ekinerja.* TO 'ekinerja'@'127.0.0.1';
FLUSH PRIVILEGES;
EXIT;
```

### 2.2. Salin kode aplikasi

```bash
sudo mkdir -p /var/www/ekinerja
sudo chown -R $USER:$USER /var/www/ekinerja
cd /var/www/ekinerja

# salin kode ke folder ini (git clone, rsync, atau unggah berkas zip)
```

### 2.3. Siapkan berkas `.env`

```bash
cp .env.example .env
nano .env
```

Yang wajib diisi:

```ini
APP_NAME="e-Kinerja Puskesmas"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ekinerja.contoh-pemda.go.id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ekinerja
DB_USERNAME=ekinerja
DB_PASSWORD=ganti_dengan_sandi_kuat

SESSION_LIFETIME=30
SESSION_SECURE_COOKIE=true
```

`APP_DEBUG=false` wajib di server produksi. Bila `true`, pesan galat akan
menampilkan isi konfigurasi kepada siapa pun yang membuka aplikasi.

### 2.4. Pasang paket dan bangun tampilan

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate

npm ci
npm run build
```

`npm run build` menghasilkan CSS, JavaScript, dan berkas huruf Inter di
`public/build/`. Langkah ini **wajib**: aplikasi tidak memanggil CDN sama sekali
karena Content-Security-Policy hanya mengizinkan `'self'`.

### 2.5. Salin berkas data awal

Salin `data_awal.json` (hasil penyalinan file Excel puskesmas) ke:

```
database/seed/data_awal.json
```

Bentuk berkasnya dijelaskan di [`database/seed/README.md`](database/seed/README.md),
lengkap dengan contoh yang bisa dicoba (`contoh-data_awal.json`).

Bila berkas ini belum tersedia, pemasangan tetap bisa dilanjutkan. Tabel
pengaturan dan daftar klaster tetap terisi; data pegawai, posyandu, dan
indikator dilewati dengan pesan di terminal, dan bisa diisi belakangan dengan
`php artisan db:seed` atau lewat menu di aplikasi.

### 2.6. Atur izin folder

Hanya dua folder yang perlu dapat ditulis oleh web server:

```bash
sudo chown -R www-data:www-data /var/www/ekinerja/storage /var/www/ekinerja/bootstrap/cache
sudo find /var/www/ekinerja/storage -type d -exec chmod 775 {} \;
sudo find /var/www/ekinerja/storage -type f -exec chmod 664 {} \;
sudo chmod -R 775 /var/www/ekinerja/bootstrap/cache
```

Pada RHEL/CentOS, ganti `www-data` dengan `nginx` atau `apache`.

### 2.7. Pasang aplikasi dan buat akun Admin pertama

```bash
php artisan ekinerja:install
```

Perintah ini:

1. membuat seluruh tabel (`php artisan migrate --force`),
2. mengisi pengaturan, daftar klaster, dan data awal,
3. membuat akun **admin** dengan kata sandi acak 12 karakter.

Kata sandi hanya ditampilkan **sekali** di terminal. Catat sekarang.
Saat login pertama, aplikasi memaksa penggantian kata sandi.

Perintah ini menolak jalan bila tabel `users` sudah berisi akun, sehingga aman
dari kesalahan menjalankannya dua kali.

Pilihan tambahan:

```bash
php artisan ekinerja:install --tanpa-migrasi   # tabel sudah dibuat sebelumnya
php artisan ekinerja:install --tanpa-seed      # tanpa mengisi data awal
```

### 2.7a. Impor angka SPM dan mutu dari Excel

Angka bulanan SPM dan indikator mutu diambil langsung dari file Excel
puskesmas. Cukup PHP; tidak perlu Python atau paket tambahan (hanya
ekstensi `zip` dan `simplexml`, yang sudah aktif di XAMPP dan Linux).

```bash
php artisan ekinerja:impor-excel --spm="SPM_TC_2026.xlsx" --mutu="REKAP_Indikator_Mutu_2026.xlsx"
```

- Tidak menghapus apa pun: akun, pegawai, dan posyandu tetap aman.
- Aman dijalankan ulang setelah Excel dibetulkan; indikator dicocokkan lewat kode.
- Angka yang sudah diisi atau diverifikasi lewat aplikasi tidak ditimpa,
  kecuali ditambah `--timpa`.
- PJ indikator mutu yang belum diatur dicocokkan dari kolom PENANGGUNG JAWAB;
  nama yang tidak dikenali masuk menu **Data perlu dicek**.
- Di akhir, perintah ini mencetak angka Excel yang meragukan (di atas 100%,
  atau teks seperti `<2 %`) supaya bisa dibetulkan.

### 2.8. Simpan konfigurasi ke cache

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Ulangi tiga perintah ini setiap kali `.env` atau kode diubah.

---

## 3. Konfigurasi web server

Web server **harus** diarahkan ke folder `public/`, bukan ke folder utama
aplikasi. Bila salah arah, berkas `.env` dapat diunduh siapa pun.

### 3.1. Nginx

```nginx
server {
    listen 80;
    server_name ekinerja.contoh-pemda.go.id;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name ekinerja.contoh-pemda.go.id;

    root /var/www/ekinerja/public;
    index index.php;

    ssl_certificate     /etc/ssl/certs/ekinerja.crt;
    ssl_certificate_key /etc/ssl/private/ekinerja.key;
    ssl_protocols       TLSv1.2 TLSv1.3;

    add_header Strict-Transport-Security "max-age=31536000" always;

    charset utf-8;
    client_max_body_size 12M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Jangan layani berkas tersembunyi, kecuali tantangan Let's Encrypt.
    location ~ /\.(?!well-known).* {
        deny all;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }
}
```

Uji lalu muat ulang:

```bash
sudo nginx -t && sudo systemctl reload nginx
```

### 3.2. Apache

Aktifkan dulu modul yang dibutuhkan:

```bash
sudo a2enmod rewrite ssl headers
```

```apache
<VirtualHost *:80>
    ServerName ekinerja.contoh-pemda.go.id
    Redirect permanent / https://ekinerja.contoh-pemda.go.id/
</VirtualHost>

<VirtualHost *:443>
    ServerName ekinerja.contoh-pemda.go.id
    DocumentRoot /var/www/ekinerja/public

    SSLEngine on
    SSLCertificateFile    /etc/ssl/certs/ekinerja.crt
    SSLCertificateKeyFile /etc/ssl/private/ekinerja.key

    Header always set Strict-Transport-Security "max-age=31536000"

    <Directory /var/www/ekinerja/public>
        AllowOverride All
        Require all granted
        Options -Indexes
    </Directory>

    # Pastikan folder aplikasi di luar public tidak dapat diakses.
    <Directory /var/www/ekinerja>
        Require all denied
    </Directory>

    ErrorLog  ${APACHE_LOG_DIR}/ekinerja-error.log
    CustomLog ${APACHE_LOG_DIR}/ekinerja-access.log combined
</VirtualHost>
```

Berkas `public/.htaccess` bawaan Laravel sudah mengatur pengalihan URL, jadi
tidak perlu ditambah apa-apa.

```bash
sudo apachectl configtest && sudo systemctl reload apache2
```

### 3.3. HTTPS dengan Let's Encrypt

Bila Pemda tidak menyediakan sertifikat:

```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d ekinerja.contoh-pemda.go.id
```

Certbot memasang pembaruan otomatis. Periksa dengan:

```bash
sudo certbot renew --dry-run
```

Setelah HTTPS aktif, pastikan `.env` berisi `SESSION_SECURE_COOKIE=true` lalu
jalankan `php artisan config:cache`.

---

## 4. Urutan kerja Admin setelah terpasang

Lakukan berurutan. Setiap langkah tercatat di menu **Log aktivitas**.

### Langkah 1 — Masuk dan ganti kata sandi

Buka `https://ekinerja.contoh-pemda.go.id`, masuk dengan username `admin` dan
kata sandi dari terminal. Aplikasi langsung meminta penggantian kata sandi.

Aturan kata sandi: minimal 8 karakter, berisi huruf dan angka, tidak memuat
username, dan berbeda dari kata sandi lama.

### Langkah 2 — Isi menu Pengaturan

**Pengaturan** → isi nama puskesmas, nama kabupaten/kota, tahun aktif (2026),
dan batas tanggal input capaian (1–28, bawaan tanggal 5).

Tahun aktif menjadi bawaan di semua halaman dan tampil sebagai badge di kanan atas.

### Langkah 3 — Periksa Beranda

Tabel **Kesiapan data master** di Beranda menunjukkan apa saja yang masih perlu
dilengkapi, lengkap dengan tautan "Lihat" ke halaman yang bersangkutan:

- indikator belum punya PJ,
- indikator belum punya target,
- indikator kumulatif belum punya sasaran,
- nama belum dicocokkan,
- pegawai aktif belum punya akun,
- lokasi belum punya kelurahan.

Kerjakan dari atas ke bawah sampai semuanya berstatus **Beres**.

### Langkah 4 — Selesaikan Data perlu dicek

**Data perlu dicek** memuat nama dari data lama yang belum dikenali, misalnya
"Atul (Camar)". Untuk setiap nama, pilih pegawai yang benar lalu tekan
**Cocokkan** — nama itu otomatis menjadi alias pegawai tersebut, sehingga
pencarian "Camar" akan menemukannya. Bila memang bukan pegawai puskesmas,
tekan **Bukan pegawai**.

### Langkah 5 — Lengkapi data pegawai

**Pegawai & akun** → periksa daftar, lengkapi NIP, profesi, jabatan, dan
klaster. Pastikan satu pegawai berjabatan **Kepala Puskesmas**; jabatan ini
dipakai untuk memberi peran `kapus` secara otomatis.

### Langkah 6 — Buat akun untuk semua pegawai

Di halaman **Pegawai & akun**, tekan **Buat akun untuk N pegawai**. Halaman
pratinjau menampilkan username dan peran awal yang akan dibuat:

- username = dua kata pertama nama tanpa gelar, contoh `anisha.sagita`,
- semua mendapat peran **Petugas**,
- PJ indikator tahun aktif mendapat tambahan **PJ Program**,
- pegawai berjabatan Kepala Puskesmas mendapat tambahan **Kepala Puskesmas**.

Setelah ditekan, muncul tabel nama/username/kata sandi. **Tabel ini hanya
tampil sekali** — cetak atau salin sebelum menutup halaman. Bila terlewat,
gunakan tombol **Reset kata sandi** pada masing-masing pegawai.

Lanjutkan dengan menambahkan peran **Tim Mutu**, **PJ Klaster**, dan
**PJ Keuangan** pada akun yang bersangkutan, serta akun **Dinkes** bila perlu.

### Langkah 7 — Lengkapi indikator dan target

**Indikator & target** → periksa indikator SPM dan Mutu hasil impor. Lengkapi
yang belum punya PJ atau target. Gunakan penyaring "Hanya yang belum ada PJ"
dan "Hanya yang belum ada target" agar cepat.

### Langkah 8 — Isi sasaran

**Sasaran** → isi sasaran riil dan sasaran DKK untuk indikator bertipe
kumulatif. Semua baris disimpan sekaligus dengan satu tombol. Angka boleh
ditulis gaya Indonesia, misalnya `19.800`.

### Langkah 9 — Periksa posyandu dan klaster

**Posyandu & lokasi** → lengkapi kelurahan dan petugas pembina.
**Klaster & kelompok** → periksa nama serta urutan K1–K5, PPI, KP, K3L, UKMP.

### Langkah 10 — Penetapan indikator

Alurnya **Draf → Diusulkan → Ditetapkan**:

| Aksi | Siapa yang boleh |
|---|---|
| Usulkan | Admin, Tim Mutu, Kepala Puskesmas |
| Tetapkan | **Hanya Kepala Puskesmas** |
| Kembalikan ke draf | Kepala Puskesmas atau Admin, wajib memberi catatan |

Admin menekan **Usulkan semua draf**, lalu Kepala Puskesmas masuk dan menekan
**Tetapkan semua yang diusulkan**. Indikator yang targetnya masih kosong akan
dilewati, kecuali indikator bertipe skor.

Bila indikator yang sudah ditetapkan kemudian diubah kode, nama, tipe input,
target, atau operatornya oleh selain Kepala Puskesmas, statusnya otomatis
kembali menjadi **Diusulkan** dan perlu ditetapkan ulang. Perubahan lain
(definisi, keterangan, urutan) tidak mengubah status.

### Langkah 11 — Tahun berikutnya

Menjelang tahun baru, **Indikator & target → Salin tahun**. Seluruh indikator
aktif disalin sebagai **draf** beserta label dan PJ yang masih aktif. Sasaran
dikosongkan karena biasanya berbeda. Kode yang sudah ada di tahun tujuan
dilewati, jadi data yang sudah dibuat manual tidak tertimpa.

---

## 5. Backup harian

### 5.1. Skrip backup

```bash
sudo mkdir -p /var/backups/ekinerja /etc/ekinerja
sudo nano /usr/local/bin/backup-ekinerja.sh
```

```bash
#!/bin/bash
# Backup harian basis data e-Kinerja. Simpanan 30 hari terakhir.
set -euo pipefail

TANGGAL=$(date +%F)
TUJUAN=/var/backups/ekinerja
BERKAS="$TUJUAN/ekinerja-$TANGGAL.sql.gz"

mkdir -p "$TUJUAN"

# Sandi dibaca dari /etc/ekinerja/my.cnf agar tidak tampil di daftar proses.
mysqldump --defaults-extra-file=/etc/ekinerja/my.cnf \
  --single-transaction --quick --routines --events \
  ekinerja | gzip -9 > "$BERKAS"

chmod 600 "$BERKAS"

# Hapus backup yang lebih tua dari 30 hari.
find "$TUJUAN" -name 'ekinerja-*.sql.gz' -mtime +30 -delete

echo "$(date '+%F %T') backup selesai: $BERKAS" >> /var/log/ekinerja-backup.log
```

Berkas kredensial terpisah:

```bash
sudo nano /etc/ekinerja/my.cnf
```

```ini
[client]
user=ekinerja
password=ganti_dengan_sandi_kuat
host=127.0.0.1
```

```bash
sudo chmod 600 /etc/ekinerja/my.cnf
sudo chmod 700 /usr/local/bin/backup-ekinerja.sh
```

### 5.2. Jadwalkan lewat cron

```bash
sudo crontab -e
```

```cron
# Backup basis data e-Kinerja setiap hari pukul 01.15
15 1 * * * /usr/local/bin/backup-ekinerja.sh
```

Uji sekali secara manual:

```bash
sudo /usr/local/bin/backup-ekinerja.sh
ls -lh /var/backups/ekinerja
```

### 5.3. Memulihkan dari backup

```bash
gunzip -c /var/backups/ekinerja/ekinerja-2026-12-01.sql.gz | \
  mysql --defaults-extra-file=/etc/ekinerja/my.cnf ekinerja
```

> Salin berkas backup ke penyimpanan lain (NAS Pemda, disk eksternal, atau
> penyimpanan awan Pemda) secara berkala. Backup yang hanya ada di server yang
> sama tidak menolong bila servernya rusak.

---

## 6. Peran dan hak akses

Satu akun boleh memiliki beberapa peran sekaligus. Menu yang tidak boleh
diakses tidak ditampilkan di menu samping, dan tetap ditolak (403) bila
alamatnya dibuka langsung.

| Kode | Nama | Hak |
|---|---|---|
| `admin` | Admin | Semua data master, akun, pengaturan, dan log |
| `kapus` | Kepala Puskesmas | Melihat semua data; **satu-satunya peran yang dapat menetapkan indikator**; melihat log |
| `tim_mutu` | Tim Mutu | Menambah/mengubah indikator, mengusulkan penetapan |
| `pj_klaster` | PJ Klaster | Melihat data, mengubah sasaran |
| `pj_program` | PJ Program | Melihat data; mengisi capaian pada Fase 1 |
| `pj_keuangan` | PJ Keuangan | Melihat data; mengelola BOK pada Fase 3 |
| `petugas` | Petugas | Melihat data master |
| `dinkes` | Dinkes | Hanya melihat |

Dua pembatasan yang tidak dapat dilewati:

- Admin tidak dapat mencabut peran Admin miliknya sendiri maupun menonaktifkan
  akunnya sendiri.
- Harus selalu ada minimal satu Admin aktif. Bila pegawai yang merupakan Admin
  terakhir dinonaktifkan, akunnya tetap aktif dan muncul peringatan.

---

## 7. Catatan teknis

### 7.1. Teknologi

- Laravel 12, PHP 8.2+
- Blade + Tailwind CSS 3 + Alpine.js (bukan SPA, bukan React/Vue)
- MySQL/MariaDB di produksi, SQLite untuk pengembangan dan pengujian
- Huruf Inter dibangun lewat Vite dari paket npm `@fontsource/inter`

### 7.2. Keamanan yang sudah dipasang

| Hal | Penerapan |
|---|---|
| Kata sandi | bcrypt |
| Pesan login | Sama untuk username tidak ada maupun kata sandi salah |
| Penguncian akun | 5 kali salah → terkunci 15 menit, tercatat di log |
| Pembatasan laju | Rute login dibatasi 10 permintaan per menit per IP |
| Sesi | 30 menit tidak aktif; cookie `HttpOnly`, `SameSite=Lax`, `Secure` di produksi; sesi diperbarui saat login |
| CSRF | Semua form |
| Mass assignment | `$fillable` pada setiap model |
| Validasi | FormRequest |
| Kueri | Hanya Eloquent/Query Builder, tanpa SQL mentah berisi masukan pengguna |
| Tampilan | Blade `{{ }}` yang selalu meloloskan tulisan; tidak ada `{!! !!}` untuk data pengguna |
| Header | `Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `X-Robots-Tag: noindex, nofollow` |
| Pendaftaran sendiri | Tidak ada. Akun hanya dibuat Admin |

### 7.3. Content-Security-Policy dan Alpine

CSP yang dipakai hanya mengizinkan sumber dari asal sendiri:

```
default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self';
font-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self';
object-src 'none'
```

Karena itu, saat mengubah tampilan ada tiga aturan yang harus dipatuhi:

1. **Tidak boleh ada** `<style>`, atribut `style="..."`, maupun `<script>`
   sebaris di Blade. Semua CSS masuk ke `resources/css/app.css`, semua JS ke
   `resources/js/`.
2. Alpine memakai paket **`@alpinejs/csp`**. Pada versi ini, atribut Alpine di
   HTML hanya boleh berisi **nama properti** atau **nama method**, bukan
   tulisan JavaScript bebas. Jadi `x-data="{open:false}"` tidak berfungsi.
   Komponen didaftarkan di `resources/js/komponen/` lalu dipasang lewat
   `Alpine.data()` di `resources/js/app.js`.
3. Menampilkan dan menyembunyikan bagian halaman dilakukan dengan menukar kelas
   Tailwind (`x-bind:class="kelasIsi"`), bukan `x-show`, agar tidak ada atribut
   style yang ditulis ke HTML.

Untuk pengembangan dengan `npm run dev`, aktifkan sementara di `.env`:

```ini
CSP_IZINKAN_VITE_DEV=true
```

Jangan pernah mengaktifkannya di server produksi.

### 7.4. Angka gaya Indonesia

Seluruh kolom angka dibaca lewat `App\Support\Angka::parse()`:

| Ditulis | Dibaca sebagai |
|---|---|
| `85,5` | 85,5 |
| `1.234,5` | 1.234,5 |
| `20.195` | 20.195 (satu titik dengan tepat 3 angka = pemisah ribuan) |
| `85.5` | 85,5 (satu titik dengan 1–2 angka = desimal) |
| `1.234.567` | 1.234.567 |

Karena `20.195` dibaca sebagai dua puluh ribu seratus sembilan puluh lima,
tulislah pecahan dengan **koma** (`0,25`), bukan titik.

Tulisan yang sama sekali tidak terbaca sebagai angka akan **ditolak**, bukan
diubah menjadi kosong. Di halaman Sasaran, isi lama dipertahankan dan muncul
peringatan menyebutkan baris mana yang salah tulis.

Angka ditampilkan kembali dengan titik ribuan dan koma desimal, serta memakai
`tabular-nums` agar kolom tabel sejajar.

### 7.5. Tiga tipe input indikator

| Tipe | Dipakai | Cara hitung |
|---|---|---|
| `rasio_bulanan` | Indikator mutu | Pembilang ÷ penyebut per bulan. Total semester = Σpembilang ÷ Σpenyebut, **bukan** rata-rata persen |
| `kumulatif_sasaran` | SPM dan cakupan PKP | Jumlah layanan per bulan dijumlahkan, lalu dibagi sasaran tahunan (riil atau DKK) |
| `skor` | PKP Klaster 1 (manajemen) | Nilai 0, 4, 7, atau 10 |

Rumusnya dipakai penuh pada Fase 1 dan 2. Pada Fase 0, tipe input hanya
menentukan kolom mana yang tampil di form dan apakah target wajib diisi.

### 7.6. Log aktivitas

Setiap penambahan, perubahan, dan penghapusan data master dicatat ke tabel
`log_aktivitas` beserta nilai lama dan nilai baru, melalui observer umum di
`app/Observers/ObserverLog.php`.

Kata sandi **tidak pernah** masuk ke log, termasuk saat penggantian dan reset.
Pengisian data awal oleh seeder juga tidak dicatat, agar log tetap berisi
tindakan manusia.

### 7.7. Warna dan desain

Token warna ada di `tailwind.config.js` dan dipakai lewat nama, bukan hex
langsung di Blade:

| Peran | Warna |
|---|---|
| Primer (tombol, menu aktif) | `#0E8F7E` |
| Primer terang / tua (gradien) | `#14B8A6` / `#0A6B5F` |
| Primer muda | `#E4F6F2` |
| Sidebar (gradien gelap) | `#0B3D3A` → `#072B29` |
| Aksen | `#E0A526` |
| Latar halaman | `#F1F6F5` |
| Garis | `#E2EBE9` |
| Teks | `#14302C` |
| Teks redup | `#5A6E6A` |

Status capaian: tercapai `#1E8A4C`, mendekati `#B7791F`, kurang `#C53030`,
info `#2B6CB0`. Warna modul: SPM biru, PKP ungu, Mutu hijau, BOK oranye.

Warna status **selalu** disertai tulisan atau ikon, tidak hanya warna, agar
tetap terbaca oleh pengguna yang sulit membedakan warna. Tombol dan isian
minimal setinggi 40px, setiap isian punya `<label>`, dan fokus papan tuts
selalu terlihat.

Grafik (cincin, donat, batang, garis kumulatif) digambar dengan SVG di
`resources/views/components/grafik/` dan dianimasikan dengan CSS murni lewat
atribut SVG, jadi tetap aman untuk CSP. Animasi mati otomatis bila perangkat
memakai pengaturan "kurangi gerakan" (`prefers-reduced-motion`).

Menu samping lebarnya tetap 256px. Di layar di bawah 820px, menu berubah
menjadi laci geser dengan latar gelap, dan ditutup dengan tombol Esc atau
dengan mengeklik di luarnya.

---

## 8. Pengembangan dan pengujian

### 8.1. Menjalankan di komputer sendiri

```bash
composer install
npm install

cp .env.example .env
# ubah APP_ENV=local, APP_DEBUG=true, DB_CONNECTION=sqlite
php artisan key:generate

touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan ekinerja:install --tanpa-migrasi --tanpa-seed

npm run build        # atau: npm run dev, dengan CSP_IZINKAN_VITE_DEV=true
php artisan serve
```

### 8.2. Menjalankan tes

```bash
php artisan test
```

Tes memakai SQLite di memori, jadi tidak menyentuh basis data mana pun.

Beberapa tes di `tests/Feature/SeederDataAsliTest.php` hanya berjalan bila
`database/seed/data_awal.json` tersedia. Tanpa berkas itu, tes tersebut
**dilewati dengan keterangan**, bukan dianggap gagal. Tes inilah yang memeriksa
angka data asli: 66 pegawai, 103 alias, 37 posyandu, 24 indikator SPM, 63
indikator mutu, sasaran DKK SPM-06 2026 bernilai 20.195, dan PJ MUT-K1-03.

Logika seeder sendiri diuji memakai berkas contoh kecil di
`tests/Fixtures/data_awal_uji.json`, sehingga tetap teruji walau data asli
belum ada.

### 8.3. Merapikan gaya kode

```bash
./vendor/bin/pint
```

### 8.4. Susunan folder penting

```
app/
  Casts/AngkaIndonesia.php      cast kolom angka gaya Indonesia
  Console/Commands/Install.php  perintah ekinerja:install
  Enums/Peran.php               daftar peran
  Http/Controllers/             satu controller per halaman
  Http/Middleware/              header keamanan, wajib ganti sandi, akun aktif, peran
  Http/Requests/                validasi tiap form
  Models/                       Pegawai, Indikator, Lokasi, dan lainnya
  Observers/ObserverLog.php     pencatat log otomatis
  Policies/IndikatorPolicy.php  aturan alur penetapan
  Support/
    Angka.php                   pembaca dan penulis angka
    Catat.php                   penulis log
    HakAkses.php                daftar izin per peran
    Kesiapan.php                tabel kesiapan data master
    NamaPengguna.php            pembuat username dari nama
    SandiSementara.php          pembuat kata sandi sementara
config/ekinerja.php             pengaturan aplikasi
database/
  migrations/                   16 migrasi
  seeders/DataAwalSeeder.php    pengisi data dari data_awal.json
  seed/                         tempat berkas data_awal.json
lang/id/                        pesan validasi Bahasa Indonesia
resources/
  css/app.css                   seluruh CSS, token warna, komponen
  js/komponen/                  komponen Alpine versi CSP
  views/                        tampilan Blade
tests/
  Feature/                      tes per modul
  Unit/                         tes helper angka, username, sandi
  Fixtures/data_awal_uji.json   data kecil untuk pengujian
```

---

## 9. Pemeliharaan dan masalah umum

### Memperbarui aplikasi

```bash
cd /var/www/ekinerja
php artisan down

git pull                       # atau salin berkas baru
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force

php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan up
```

### Lupa kata sandi Admin

Minta Admin lain menekan **Reset kata sandi** pada halaman pegawai yang
bersangkutan. Bila tidak ada Admin lain yang bisa masuk, buat kata sandi baru
dari server:

```bash
php artisan tinker
```

```php
$u = App\Models\User::where('username', 'admin')->first();
$u->forceFill(['password' => 'SandiBaru2026', 'harus_ganti_sandi' => true])->saveQuietly();
```

### Akun terkunci dan tidak mau menunggu

Penguncian berlangsung 15 menit. Untuk membukanya lebih cepat, Admin cukup
menekan **Reset kata sandi** pada akun tersebut — tombol itu sekaligus
menghapus kuncinya.

### Tampilan rusak atau huruf tidak muncul

Berarti `npm run build` belum dijalankan atau folder `public/build` tidak
tersalin ke server.

```bash
npm ci && npm run build
```

### Halaman putih atau galat 500

```bash
tail -n 50 storage/logs/laravel.log
```

Penyebab paling sering: folder `storage` dan `bootstrap/cache` belum dapat
ditulis web server (lihat langkah 2.6), atau `php artisan config:cache` belum
dijalankan ulang setelah `.env` diubah.

### Galat 419 saat menekan tombol Simpan

Sesi sudah berakhir (30 menit tidak aktif). Muat ulang halaman lalu masuk lagi.
Bila terjadi terus-menerus padahal baru masuk, periksa bahwa
`SESSION_SECURE_COOKIE` sesuai: `true` hanya bila aplikasi benar-benar dibuka
lewat HTTPS.

### Menambah data awal setelah pemasangan

```bash
# salin dulu database/seed/data_awal.json, lalu:
php artisan db:seed
```

Seeder memakai `updateOrCreate` untuk indikator dan lokasi, jadi aman
dijalankan ulang. Data pegawai akan bertambah, bukan tertimpa — jalankan
`php artisan migrate:fresh --seed` bila ingin mengisi dari nol (**semua data
yang sudah ada akan hilang**).

---

## Lisensi

Aplikasi internal puskesmas. Kerangka Laravel berlisensi MIT.

# HIPMI PT PalComTech — Panel Admin

Aplikasi profil HIPMI PT PalComTech berbasis Laravel 12 + Livewire.

## Setup lokal

```bash
git clone <repo>
cd project-hipmi
composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link

php artisan serve
```

Buka `http://127.0.0.1:8000`.

### Password akun_admin saat `db:seed`

Seeder hanya membuat akun admin yang belum ada; akun yang sudah ada tidak diubah (password, peran, status aktif, dan `must_change_password` tetap dipertahankan). Password untuk akun baru ditentukan sebagai berikut:

- Jika `SEED_ADMIN_PASSWORD` diisi di `.env` sebelum `config:cache`, password tersebut dipakai apa adanya.
- Jika dikosongkan, seeder membuat password acak dan **menampilkannya di terminal hanya saat akun baru dibuat**. Catat password ini; tidak disimpan di tempat lain.

Akun baru hasil seed memakai `must_change_password = true`, sehingga pemilik akun wajib mengganti password setelah login pertama.

### Database lama (sudah pernah diisi sebelum perbaikan keamanan)

Password bawaan `hipmi2026` **masih bisa dipakai** pada akun lama yang belum di-reset; menjalankan `db:seed` ulang juga tidak mengubah akun yang sudah ada. Password bawaan wajib diganti atau di-reset manual dengan perintah berikut:

```bash
php artisan hipmi:reset-default-passwords --dry-run
php artisan hipmi:reset-default-passwords
```

Perintah ini hanya menyentuh akun yang masih cocok dengan password bawaan lama. Tanpa `--dry-run`, setiap akun mendapat password acak baru yang ditampilkan di terminal, ditandai wajib ganti password, dan sesi aktifnya dihapus jika `SESSION_DRIVER=database`.

## Deploy produksi

```bash
composer install --no-dev --optimize-autoloader
npm install && npm run build

php artisan key:generate --force
php artisan migrate --force
php artisan storage:link

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Nilai `SEED_ADMIN_PASSWORD`, `SITE_WHATSAPP`, dan `SITE_EMAIL` didefinisikan di `config/hipmi.php` dan dibaca seeder lewat `config('hipmi.seed.*')`, sehingga diisi di `.env` **sebelum** `php artisan config:cache` (atau jalankan `db:seed` sebelum config di-cache). Setelah cache config aktif, perubahan `.env` tidak terbaca sampai cache dibuat ulang.

Jangan lupa jalankan `hipmi:reset-default-passwords` sekali pada database produksi yang sudah ada (lihat bagian sebelumnya).

### Cadangan data

Menu **Pengaturan → Unduh Cadangan** mengekspor konten situs (pengaturan, struktur, program, informasi, galeri, usaha, pengajuan, pendaftaran). Akun admin **tidak ikut** diekspor: berkas cadangan tidak memuat `users`, hash sandi, atau data login. Setelah impor cadangan ke instalasi baru, buat akun admin dengan `php artisan db:seed` lalu ganti password default.

### Environment wajib produksi

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_KEY=                 # hasil php artisan key:generate
APP_URL=https://domain-anda
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
DB_BUSY_TIMEOUT=30000    # SQLite: tunggu maksimum 30 detik saat database dikunci
DB_JOURNAL_MODE=WAL      # SQLite: WAL untuk konkurensi pembaca/penulis yang lebih baik
SITE_WHATSAPP=           # nomor WhatsApp organisasi, angka saja
SITE_EMAIL=              # email organisasi
TRUSTED_PROXIES=         # kosongkan jika tidak ada proxy/load balancer
```

`SITE_WHATSAPP` dan `SITE_EMAIL` ditulis ke tabel `settings` saat `db:seed` (dibaca dari config yang dibekukan saat `config:cache`) dan dipakai sebagai kontak publik. Jika dikosongkan, tautan kontak yang bersangkutan tidak ditampilkan.

### Trusted proxy

Biarkan `TRUSTED_PROXIES` kosong kecuali aplikasi benar-benar berada di belakang proxy. Isi dengan alamat IP proxy yang dipisah koma, misalnya `TRUSTED_PROXIES=10.0.0.5,10.0.0.6`.

Nilai `TRUSTED_PROXIES=*` **hanya boleh dipakai** jika aplikasi berada di belakang load balancer yang dikontrol sendiri. Dengan `*` atau proxy sembarangan, header `X-Forwarded-For` dari klien bisa dipercaya sehingga pembatasan berbasis IP (antara lain rate limit form publik) dapat dilewati.

Isi `TRUSTED_PROXIES` di `.env` **sebelum** menjalankan `php artisan config:cache`. Nilainya dibaca lewat `config/trustedproxy.php` dan dibekukan saat cache config dibuat. Setelah mengubah nilai di `.env`, jalankan ulang `php artisan config:cache` agar perubahan terbaca; selama cache config aktif, perubahan `.env` tidak memengaruhi aplikasi.

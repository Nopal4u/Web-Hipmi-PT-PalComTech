# Ringkasan Pemeriksaan Lanjutan #12 — Konfigurasi Seed HIPMI

- Cabang: `fix/audit-hipmi-2026-11`
- Baseline: 142 test
- Lingkup: verifikasi lokasi kunci config seed, perbaikan kecil bila terbukti salah, test tambahan, README.
- Tidak ada `git add`/commit/stash/reset/checkout/restore, tidak ada Pint massal, tidak menjalankan `db:seed` terhadap database lokal asli.

## Langkah 1 — Verifikasi (baca/tinker, tanpa `config([...])` manual)

**Kunci yang dibaca `database/seeders/HipmiSeeder.php`:**
- Baris 271: `config('hipmi.seed.admin_password')`
- Baris 305: `config('hipmi.seed.whatsapp', '')`
- Baris 306: `config('hipmi.seed.email', '')`

**Sebelum perbaikan, kunci itu didefinisikan di `config/services.php`** sebagai `'hipmi' => ['seed' => [...]]` di dalam array yang dikembalikan file tersebut. Karena Laravel memetakan `config/services.php` ke awalan `services`, kunci efektifnya adalah `services.hipmi.seed`, bukan `hipmi.seed`.

Hasil `php artisan tinker --execute="dump([...])"` pada boot default (tanpa mengisi config manual):

```text
array:2 [
  "hipmi.seed" => null
  "services.hipmi.seed" => array:3 [
    "admin_password" => null
    "whatsapp" => ""
    "email" => ""
  ]
]
```

**Kesimpulan:** kecurigaan benar. `config('hipmi.seed')` kosong pada aplikasi sungguhan; seeder jatuh ke fallback (`Str::password(16)` dan string kosong untuk kontak).

## Langkah 2 — Perbaikan

Karena `config('hipmi.seed')` kosong:
- Dibuat `config/hipmi.php` berisi `['seed' => ['admin_password', 'whatsapp', 'email']]` dengan `env()` yang sama persis.
- Kunci `'hipmi'` dihapus dari `config/services.php`. Setelah penghapusan, file `config/services.php` kembali identik dengan HEAD (tidak ada diff).
- `database/seeders/HipmiSeeder.php` **tidak diubah** karena already membaca kunci yang benar.

Verifikasi ulang dengan tinker yang sama:

```text
array:2 [
  "hipmi.seed" => array:3 [
    "admin_password" => null
    "whatsapp" => ""
    "email" => ""
  ]
  "services.hipmi.seed" => null
]
```

## Langkah 3 — Test tambahan

Ditambahkan di `tests/Feature/SeederIdempotencyTest.php`:

```php
test('config hipmi.seed tersedia pada boot default tanpa diisi manual', function () {
    $seed = config('hipmi.seed');

    expect($seed)->toBeArray()
        ->and($seed)->toHaveKeys(['admin_password', 'whatsapp', 'email']);
});
```

Test ini tidak memanggil `config([...])` untuk kunci seed. Test lama “seeder membaca nilai dari config yang bisa di-cache” tetap dipertahankan apa adanya.

## Langkah 4 — README

`README.md` bagian deploy kini menyebut lokasi definisi secara eksplisit: nilai `SEED_ADMIN_PASSWORD`, `SITE_WHATSAPP`, dan `SITE_EMAIL` didefinisikan di `config/hipmi.php` dan dibaca lewat `config('hipmi.seed.*')` sebelum `config:cache`.

## Hasil `php artisan test`

**143 passed (525 assertions)**, durasi ~8,89 detik. Baseline 142 → +1 test. Semua test lama tetap hijau.

## File dengan perubahan lama pemilik

Tidak ada. File yang disentuh (`README.md`, `config/hipmi.php`, `config/services.php`, `tests/Feature/SeederIdempotencyTest.php`, `database/seeders/HipmiSeeder.php`) tidak memiliki perubahan lama pemilik. `config/services.php` akhirnya bersih kembali; perubahan lain di working tree dibiarkan utuh.

## Hal yang diragukan / catatan

- Ringkasan sebelumnya (`RINGKASAN_PERBAIKAN_FASE4_BAGIAN1_HIPMI.md`) menyebut config diletakkan di `config/services.php`; pernyataan itu kini **tergantikan** oleh ringkasan ini.
- Nilai `admin_password` tampil `null` pada tinker karena `.env` lokal tidak mengisi `SEED_ADMIN_PASSWORD`; ini sesuai definisi `env('SEED_ADMIN_PASSWORD')` tanpa default.
- Tidak ada commit dibuat; pekerjaan berhenti setelah verifikasi dan test.

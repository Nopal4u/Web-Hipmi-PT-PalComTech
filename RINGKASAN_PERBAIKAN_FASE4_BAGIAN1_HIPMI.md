# Ringkasan Perbaikan Audit HIPMI — Fase 4 Bagian 1 (#13, #14, #12)

- Cabang: `fix/audit-hipmi-2026-11`
- HEAD awal: `abf6b3b`
- Baseline: 136 test
- Urutan dikerjakan: #13 → #14 → #12
- Tidak ada `git add`/commit/stash/reset/checkout/restore, tidak ada Pint massal, tidak ada refaktor `Team.php`.
- `db:seed` dan `hipmi:reset-default-passwords` **tidak** dijalankan terhadap `database.sqlite` asli; seeder hanya dijalankan di database test lewat `RefreshDatabase`.

## Temuan #13 — Petunjuk trusted proxy di README menyesatkan

**Status:** selesai (dokumentasi saja).

**Verifikasi kode (bukan reproduksi test):**
- `bootstrap/app.php:15` memanggil `App\Support\TrustedProxy::configured()`.
- `config/trustedproxy.php:8` membaca `env('TRUSTED_PROXIES', '')` di dalam file config, jadi nilai dibekukan saat `config:cache`.
- `app/Support/TrustedProxy.php:15-17` memakai `config('trustedproxy.proxies', '')` ketika repository config sudah bound, dengan fallback `env('TRUSTED_PROXIES', '')` hanya saat config belum bound. Sesuai instruksi, fallback ini **hanya dilaporkan, tidak diubah**.

**Dampak nyata vs laporan:** klaim README bahwa `TRUSTED_PROXIES` harus diset lewat environment proses PHP-FPM tidak sesuai kode. Yang benar: isi `.env` sebelum `config:cache`; setelah cache aktif, perubahan `.env` tidak terbaca sampai cache dibuat ulang. Risiko fallback `env()` di luar config tetap ada secara teori pada fase bootstrap sebelum config terdaftar, tetapi tidak mengubah kesimpulan README.

**File diubah:** `README.md` (bagian Trusted proxy).

**Test ditambah:** tidak ada (temuan dokumen).

**Pesan commit yang disarankan:** `fix(audit-#13): perbaiki petunjuk TRUSTED_PROXIES di README`

## Temuan #14 — Klaim password bawaan salah dan login gagal tidak tercatat

**Status:** selesai.

**Bukti reproduksi (sebelum perbaikan):**
- Test baru `tests/Feature/LoginAuditTest.php` awalnya gagal: login salah tidak menghasilkan baris `LOGIN_FAILED` (actual 0, expected 1).
- Test login berhasil lolos sebelum perbaikan (memang belum ada log gagal), test rate limit 5 percobaan/menit juga lolos → perilaku rate limit tidak berubah.
- Satu assertion IP sempat gagal karena harness `Livewire::test` mengirim request internal dengan IP `127.0.0.1`; Production sudah memakai `request()->ip()`. Assertion test disesuaikan dengan memanggil instance `Login` langsung; kode produksi tidak diubah untuk ini.

**Dampak nyata vs laporan:**
- Bagian “login gagal tidak tercatat” **benar** dan kini dicatat sebagai `LOGIN_FAILED` di modul `AUTH` berisi username (dipotong 100 karakter) dan IP, tanpa password.
- Klaim laporan bahwa password bawaan lama harus “ditolak” **sengaja tidak diterapkan**, karena prompt eksplisit melarang memblokir login password bawaan (risiko mengunci semua admin). README kini menyatakan apa adanya: `hipmi2026` masih bisa dipakai pada akun lama dan wajib diganti/direset manual lewat `php artisan hipmi:reset-default-passwords` (tersedia `--dry-run`).
- Pesan pengguna tetap generik: tidak ada perbedaan antara “pengguna tidak ada” dan “password salah”. Rate limit tetap 5 percobaan per menit per username+IP.

**File diubah:** `README.md`, `app/Livewire/Actions/Admin/Login.php`, `tests/Feature/LoginAuditTest.php` (baru).

**Test ditambah:** 4 test di `tests/Feature/LoginAuditTest.php` — log gagal tanpa password, truncation username 100 karakter, login sukses tanpa `LOGIN_FAILED`, batas lima percobaan tidak berubah.

**Pesan commit yang disarankan:** `fix(audit-#14): catat LOGIN_FAILED dan perbaiki petunjuk password bawaan`

## Temuan #12 — Seeder menimpa kredensial dan mengabaikan env saat config di-cache

**Status:** selesai.

**Bukti reproduksi (sebelum perbaikan):**
- `tests/Feature/SeederIdempotencyTest.php` gagal pada test “seeder ulang tidak mengubah kredensial admin yang sudah ada”: password yang sudah diganti pemilik ditimpa lagi oleh seeder.
- Test “seeder membaca nilai dari config yang bisa di-cache” gagal: seeder masih memakai `env('SEED_ADMIN_PASSWORD')`, `env('SITE_WHATSAPP', '')`, `env('SITE_EMAIL', '')`, sehingga nilai yang diset lewat `config()` tidak terbaca.

**Dampak nyata vs laporan:** sesuai laporan. `updateOrCreate` menimpa password, role, `is_active`, dan `must_change_password` pada admin yang sudah ada; `env()` di seeder mengembalikan null setelah `config:cache`. Kini `firstOrCreate`, kredensial/status hanya diisi saat user baru (`wasRecentlyCreated`), password acak hanya ditampilkan untuk akun baru, dan nilai seed dibaca lewat `config('hipmi.seed.*')` (ditambahkan di `config/services.php` sebagai key `hipmi` level atas).

**File diubah:** `database/seeders/HipmiSeeder.php`, `config/services.php`, `README.md` (bagian seed/config cache), `tests/Feature/SeederIdempotencyTest.php`.

**Test ditambah:** 2 test di `tests/Feature/SeederIdempotencyTest.php` — idempotensi kredensial admin existing dan pembacaan nilai dari config.

**Pesan commit yang disarankan:** `fix(audit-#12): jangan timpa kredensial admin saat seed ulang`

## Hasil `php artisan test`

- Setelah #13 + #14 (saat #12 belum diubah): **139 passed, 3 failed (516 assertions)**. Gagal: 2 test seeder yang memang belum diperbaiki, serta 1 assertion IP akibat harness Livewire (bukan bug produksi).
- Setelah #12 selesai: **142 passed (521 assertions)**, durasi ~8,83 detik. Baseline 136 → bertambah 6 test.

## File dengan perubahan lama pemilik

Tidak ada file yang diubah dalam pekerjaan ini yang sebelumnya sudah memiliki perubahan lama pemilik (`git status --short -- <enam path yang disentuh>` kosong sebelum mulai). Working tree masih memuat banyak perubahan/deletion lama pemilik di file lain; semuanya dibiarkan apa adanya, tidak dibatalkan atau dirapikan.

## Hal yang diragukan / catatan

- Fallback `env('TRUSTED_PROXIES', '')` di `app/Support/TrustedProxy.php:17` sengaja dibiarkan sesuai instruksi, meski berada di luar file config.
- Klaim #14 tentang menolak hash password bawaan tidak diterapkan karena bertentangan dengan prompt; risikonya adalah akun lama tetap bisa login sampai reset manual dijalankan, seperti yang kini dinyatakan README.
- Test assertion IP memakai instance `Login` langsung karena `Livewire::test` mengganti request dengan IP `127.0.0.1`; produksi tetap memakai `request()->ip()`.
- Key config ditaruh di `config/services.php` sebagai `hipmi.seed.*` (level atas array return), bukan file baru, agar sesuai permintaan `config('hipmi.seed....')` tanpa menambah file config baru.
- Tidak ada commit dibuat; pekerjaan berhenti di Fase 4 bagian pertama sesuai instruksi.

# Ringkasan Perbaikan Audit HIPMI — Fase 4 Bagian 2 & Fase 5 (#19, #20, #17, #18)

- Cabang: `fix/audit-hipmi-2026-11`
- Baseline: 143 test
- Urutan dikerjakan: #19 → #20 → #17 → #18
- Tidak ada `git add`/commit/stash/reset/checkout/restore/push/amend/rebase/clean, tidak ada Pint massal, tidak ada refaktor `Team.php`.
- Tidak menjalankan `db:seed` / `hipmi:reset-default-passwords` terhadap database lokal asli; seeder hanya di test bila dipakai.
- Tidak mengerjakan “Bonus pembersihan”.

## Temuan #19 — Angka dummy di beranda

**Status:** selesai.

**Reproduksi:** test baru `tests/Feature/HomeMetricsTest.php` awalnya gagal pada `data-n="30"` (HTML beranda masih memuat metrik dummy).

**Dampak nyata vs laporan:** laporan benar; keempat angka bersifat hardcode. Verifikasi sumber di `Home.php`:
- `30+` “Anggota aktif & founder mahasiswa” → butuh query `Member` (tidak ada di `Home.php`) → dihapus.
- `6` “Divisi strategis” → butuh query `Division` → dihapus.
- `24+` “Program kerja & workshop per tahun” → butuh query `Program` → dihapus.
- `100%` “Praktik bisnis nyata…” → tidak ada sumber data sama sekali → dihapus.

`Home.php` hanya memuat `GalleryAlbum`/`Information` (masing-masing `limit(4)`), `Setting::get('whatsapp')`, dan `Setting::get('ticker')`; tidak ada angka yang cocok dengan keempat label tanpa query tambahan. Jadi seluruh blok `.met` dihapus, bukan mengganti dengan angka dari koleksi yang tidak relevan. `Home.php` tidak diubah (file ini punya perubahan lama pemilik).

**File diubah:** `resources/views/livewire/home.blade.php`. **Test ditambah:** 1 (`HomeMetricsTest.php`). **Commit:** `fix(audit-#19): hapus angka dummy metrik beranda`

**Test setelah temuan:** 144 passed.

## Temuan #20 — Waktu tampil UTC (Opsi A)

**Status:** selesai.

**Reproduksi:** dua test baru `tests/Feature/AuditDisplayTimezoneTest.php` awalnya gagal: halaman Audit menampilkan `28 Nov 2026 03:00`, CSV menampilkan `Waktu,2026-11-28 03:00:00`, tanpa label WIB.

**Dampak nyata vs laporan:** masalah tampilan benar, tetapi prompt menggantikan saran laporan (`APP_TIMEZONE`): `app.timezone` tetap `UTC`. Ditambahkan `config('app.display_timezone')` default `Asia/Jakarta` + `APP_DISPLAY_TIMEZONE` di `.env.example`. Konversi hanya saat tampil di halaman Audit dan CSV-nya; DB tetap menyimpan `2026-11-28 03:00:00` (dibuktikan kedua test).

Halaman admin lain yang menampilkan jam **tidak diubah**, hanya dicatat:
- `resources/views/livewire/admin/submissions.blade.php:124`
- `resources/views/livewire/admin/registrations.blade.php:33,46`
- `resources/views/livewire/admin/accounts.blade.php:69` (`last_login_at`)
- Ekspor CSV lain: `app/Livewire/Actions/Admin/Submissions.php:340`, `Registrations.php:91`
- `gallery.blade.php` / `programs.blade.php` menampilkan label tanggal acara, bukan `created_at`, juga tidak diubah.

**File diubah:** `config/app.php`, `.env.example`, `app/Livewire/Actions/Admin/Audit.php`, `resources/views/livewire/admin/audit.blade.php`. **Test ditambah:** 2. **Commit:** `fix(audit-#20): tampilkan waktu Audit dalam WIB tanpa mengubah data UTC`

**Test setelah temuan:** 146 passed.

## Temuan #17 — Halaman publik memuat semua baris

**Status:** selesai.

**Reproduksi:** dua test baru `tests/Feature/PublicListLimitTest.php` awalnya gagal dengan 250 baris tampil (expected 200).

**Dampak nyata vs laporan:** sesuai laporan. `InformationPage` dan `Businesses` mengambil seluruh baris dan menyisipkannya sebagai JSON di HTML. Kini `limit((int) config('hipmi.public_list_limit', 200))` dipasang **setelah** `orderBy`, sebelum `get()`. Tidak ada query baru; `payload` JSON ikut terbatasi karena berasal dari koleksi yang sama.

Pemeriksaan angka/filter: blade tidak menurunkan angka total dari koleksi; tab informasi berasal dari `Information::CATEGORIES` statis, bukan jumlah baris. Tidak ada angka yang menyesatkan. Catatan konsekuensi: filter kategori informasi masih diterapkan pada koleksi yang sudah dibatasi, sehingga kategori tertentu bisa menampilkan lebih sedikit dari 200 dan entri lama di luar 200 teratas tidak muncul.

Data ke-200 ke atas tidak tampil. Paginasi/load-more adalah keputusan pemilik di luar cakupan pekerjaan ini.

**File diubah:** `config/hipmi.php` (untracked dari pekerjaan sebelumnya; ditambah `public_list_limit`), `app/Livewire/Actions/InformationPage.php`, `app/Livewire/Actions/Businesses.php`. **Test ditambah:** 2. **Commit:** `fix(audit-#17): batasi daftar publik informasi dan UMKM ke 200 baris`

**Test setelah temuan:** 148 passed.

## Temuan #18 — CI hijau tapi belum tentu aman

**Status:** selesai dengan dua catatan (sync check dan Pint tidak diterapkan).

**Reproduksi / bukti:**
- a) `node --check resources/js/hipmi.js` dijalankan lokal: **lolos** (tanpa output, exit 0), sehingga langkah ditambahkan ke `tests.yml`. Pemeriksaan “public/hipmi.* sama dengan resources/hipmi.*” **tidak ditambahkan**: tidak ada kode/README yang menyatakan keduanya dimaksudkan identik; hanya laporan audit yang menyarankannya. Tidak ada file `hipmi.*` yang disentuh.
- b) `lint.yml` tidak diubah; Pint auto-fix tetap nonaktif. Opsi yang **tidak diterapkan**: `git diff --name-only --diff-filter=ACMR HEAD | grep '\.php$' | xargs ./vendor/bin/pint --test`.
- c) YAML divalidasi dengan `python yaml.safe_load`: `tests.yml` → `name: tests`, `lint.yml` → `name: linter` (keduanya valid). Tidak ada action pihak ketiga baru, versi action tidak diubah.
- d) Dua test pertama `PublicFormRateLimitTest` kini memakai `fn () => Livewire::test(...)` untuk setiap submit; dua test “dua instance …” (test #7 yang ada) tetap dipertahankan. Filter: 4 passed.
- e) Uji mutasi `SuperAdminRaceTest`:
  1. SHA256 `app/Livewire/Actions/Admin/Accounts.php` sebelum: `5EC7EAD7E7452B9E00E7FD78D0E2B1570C5716C54B6F24AE10692F64708FF5D5`.
  2. Guard `|| ($user->role === 'super_admin' && $activeCount < 2)` pada method `delete()` dihapus sementara. Test gagal: `SuperAdminRaceTest > guard activeCount < 2 …`, `Expecting null not to be null` di baris 38 (target terhapus).
  3. File dikembalikan persis; SHA256 setelah: `5EC7EAD7E7452B9E00E7FD78D0E2B1570C5716C54B6F24AE10692F64708FF5D5` — **sama**. `git diff --stat` untuk file itu kosong. Test hijau kembali.
  4. Skenario kini menghasilkan `activeCount = 1` (actor aktif, target super admin nonaktif); actor **tidak** dinonaktifkan oleh test. Mutasi hanya membuktikan guard pada jalur `delete()`.
- f) `php -l` pada 11 file PHP yang diubah/dimutasi: semua “No syntax errors detected”.

**Dampak nyata vs laporan:** klaim test super-admin lama benar (actor ikut dinonaktifkan sehingga guard tidak tercapai). Klaim Pint benar tetapi sengaja tidak diaktifkan sesuai instruksi. Klaim syntax error `hipmi.js` kini tertutup oleh `node --check`, bukan oleh build Vite.

**File diubah:** `.github/workflows/tests.yml`, `tests/Feature/PublicFormRateLimitTest.php`, `tests/Feature/SuperAdminRaceTest.php`. `lint.yml` dan `Accounts.php` akhir tidak berubah. **Test ditambah:** 0 (test lama diperkuat). **Commit:** `fix(audit-#18): perkuat CI syntax check dan test rate limit/guard super admin`

**Test setelah temuan:** 148 passed.

## Hasil `php artisan test`

- Setelah #19: 144 passed
- Setelah #20: 146 passed
- Setelah #17: 148 passed
- Setelah #18: **148 passed (553 assertions)**, ~10 detik, 0 gagal.

## File dengan perubahan lama pemilik sebelum disentuh

Dicek dengan `git diff --stat -- <file>` sebelum mengedit:
- `app/Livewire/Actions/Home.php` — ada perubahan lama (`Url::external`); **tidak diubah**.
- `app/Livewire/Actions/InformationPage.php` — ada perubahan lama (`Url::external`); **diubah seminimal mungkin** hanya pada baris query `limit()`; baris pemilik tidak disentuh.
- `resources/views/livewire/businesses.blade.php` — ada perubahan lama (lightbox/wizard); **tidak diubah**.
- `resources/views/livewire/information-page.blade.php` — ada perubahan lama (`Url::external`); **tidak diubah**.
- `app/Models/User.php` — ada perubahan lama (role/akses); **tidak diubah**. Guard sebenarnya ada di `app/Livewire/Actions/Admin/Accounts.php`, yang bersih sebelum dimutasi dan dikembalikan persis.

`Audit.php` dan `audit.blade.php` diperiksa lebih dulu: bersih sebelum diubah. Workflow dan file test yang diubah juga bersih sebelum diubah. Perubahan lama pemilik di file lain dibiarkan utuh.

## File baru (untracked) dari pekerjaan ini

- `tests/Feature/HomeMetricsTest.php`
- `tests/Feature/AuditDisplayTimezoneTest.php`
- `tests/Feature/PublicListLimitTest.php`
- `RINGKASAN_FASE4_BAGIAN2_DAN_FASE5_HIPMI.md` (file ini)

Catatan: `config/hipmi.php` juga untracked, tetapi berasal dari pekerjaan #12 sebelumnya; pada pekerjaan ini hanya ditambah kunci `public_list_limit`. Jangan sampai tertinggal saat commit nanti.

## Hasil `php -l`

Semua lolos: `config/app.php`, `app/Livewire/Actions/Admin/Audit.php`, `config/hipmi.php`, `app/Livewire/Actions/InformationPage.php`, `app/Livewire/Actions/Businesses.php`, `tests/Feature/HomeMetricsTest.php`, `tests/Feature/AuditDisplayTimezoneTest.php`, `tests/Feature/PublicListLimitTest.php`, `tests/Feature/PublicFormRateLimitTest.php`, `tests/Feature/SuperAdminRaceTest.php`, `app/Livewire/Actions/Admin/Accounts.php`.

## Hal yang diragukan / tidak bisa dipastikan

- #19: tidak ada sumber angka nyata di `Home.php` untuk keempat metrik; mengembalikan angka “asli” butuh query baru dan dilarang, jadi blok metrik dihapus.
- #20: label `WIB` sengaja ditulis tetap sesuai permintaan; bila `APP_DISPLAY_TIMEZONE` diganti ke zona lain, label perlu disesuaikan. `app.timezone` tetap `UTC`.
- #17: batas 200 dibaca dari config; filter kategori informasi bekerja di atas 200 teratas. Tidak ada paginasi/load-more.
- #18: tidak ada bukti kode/README bahwa `public/hipmi.*` harus identik dengan `resources/hipmi.*`, maka pengecekan sinkronisasi tidak ditambahkan. `lint.yml` juga tidak menyalakan `pint --test`.
- Uji mutasi #18 hanya membuktikan guard `delete()`; jalur `toggleActive()` tidak dapat mencapai `activeCount < 2` tanpa menonaktifkan actor/target, jadi tidak dimutasi.
- Tidak ada commit dibuat; pekerjaan berhenti di sini.

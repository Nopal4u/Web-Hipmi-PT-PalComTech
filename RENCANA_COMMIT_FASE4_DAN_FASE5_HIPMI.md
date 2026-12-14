# RENCANA COMMIT FASE 4 & FASE 5 — Audit HIPMI

- Cabang: `fix/audit-hipmi-2026-11`
- HEAD: `abf6b3b1e5db340661c8dbd623fc22080a2ffaf7`
- Staged: kosong (`git diff --cached --stat` tidak menghasilkan output)
- Baseline: 148 test
- Urutan commit: #13 → #14 → #12 → #19 → #20 → #17 → #18

File ini dibuat sebagai ringkasan rencana sesuai permintaan lanjutan. Tidak ada file repositori lain yang diubah; tidak ada perintah git yang memodifikasi state yang dijalankan.

## Tabel rencana commit

| # | Pesan commit | File | Hunk (header diff) | Pemilik hunk |
|---|---|---|---|---|
| 1 | `fix(audit-#13): perbaiki petunjuk TRUSTED_PROXIES di README` | `README.md` | `@@ -85,4 +87,4 @@` (U0: `@@ -88 +90 @@`) | audit #13 |
| 2 | `fix(audit-#14): catat LOGIN_FAILED dan perbaiki petunjuk password bawaan` | `app/Livewire/Actions/Admin/Login.php` | `@@ -6,6 +6,7 @@` (`use Str`), `@@ -55,6 +56,12 @@` (`AuditLog::record`) | audit #14 |
| 2 | » | `README.md` | bagian dari `@@ -22,16 +22,16 @@`, tepatnya U0 `@@ -34 +34 @@` | audit #14 (dengan klausa #12 menempel, lihat catatan) |
| 2 | » | `tests/Feature/LoginAuditTest.php` | seluruh file (untracked) | audit #14 |
| 3 | `fix(audit-#12): jangan timpa kredensial admin saat seed ulang` | `database/seeders/HipmiSeeder.php` | `@@ -266,9 +266,9 @@`, `@@ -278,7 +278,7 @@`, `@@ -291,7 +291,9 @@`, `@@ -300,8 +302,8 @@` | audit #12 |
| 3 | » | `config/hipmi.php` | seluruh file (untracked), **masukkan utuh** termasuk `public_list_limit` milik #17 | audit #12 + #17 (sesuai instruksi) |
| 3 | » | `README.md` | sebagian `@@ -22,16 +22,16 @@` (U0 `@@ -25 +25 @@`, `@@ -27,2 +27,2 @@`, `@@ -30 +30 @@`), `@@ -55,6 +55,8 @@`, `@@ -77,7 +79,7 @@` | audit #12 |
| 3 | » | `tests/Feature/SeederIdempotencyTest.php` | `@@ -7,7 +7,9 @@`, `@@ -27,6 +29,50 @@` | audit #12 |
| 4 | `fix(audit-#19): hapus angka dummy metrik beranda` | `resources/views/livewire/home.blade.php` | `@@ -22,12 +22,6 @@` | audit #19 |
| 4 | » | `tests/Feature/HomeMetricsTest.php` | seluruh file (untracked) | audit #19 |
| 5 | `fix(audit-#20): tampilkan waktu Audit dalam WIB tanpa mengubah data UTC` | `config/app.php` | `@@ -69,6 +69,11 @@` | audit #20 |
| 5 | » | `.env.example` | `@@ -3,6 +3,8 @@` | audit #20 |
| 5 | » | `app/Livewire/Actions/Admin/Audit.php` | `@@ -34,11 +34,13 @@` | audit #20 |
| 5 | » | `resources/views/livewire/admin/audit.blade.php` | `@@ -38,7 +38,7 @@`, `@@ -55,7 +55,7 @@` | audit #20 |
| 5 | » | `tests/Feature/AuditDisplayTimezoneTest.php` | seluruh file (untracked) | audit #20 |
| 6 | `fix(audit-#17): batasi daftar publik informasi dan UMKM ke 200 baris` | `app/Livewire/Actions/InformationPage.php` | **hanya** `@@ -15,7 +16,8 @@` (baris `limit()`) | audit #17 |
| 6 | » | `app/Livewire/Actions/Businesses.php` | `@@ -172,7 +172,8 @@` | audit #17 |
| 6 | » | `tests/Feature/PublicListLimitTest.php` | seluruh file (untracked) | audit #17 |
| 7 | `fix(audit-#18): perkuat CI syntax check dan test rate limit/guard super admin` | `.github/workflows/tests.yml` | `@@ -35,6 +35,9 @@` | audit #18 |
| 7 | » | `tests/Feature/PublicFormRateLimitTest.php` | `@@ -9,23 +9,21 @@`, `@@ -34,7 +32,7 @@`, `@@ -47,19 +45,17 @@` | audit #18 |
| 7 | » | `tests/Feature/SuperAdminRaceTest.php` | `@@ -2,8 +2,6 @@`, `@@ -14,38 +12,30 @@` | audit #18 |

## Hunk yang menempel / bercampur

| File | Hunk | Temuan | Dapat dipisah? | Keterangan |
|---|---|---|---|---|
| `README.md` | `@@ -22,16 +22,16 @@` | #12 + #14 **menempel dalam satu hunk default** | **Ya** | U0 menunjukkan blok #12 (`@@ -25`, `@@ -27,2`, `@@ -30`) dan blok #14 (`@@ -34`) dipisah oleh 3 baris konteks tak berubah (baris kosong + heading `### Database lama...` + baris kosong). Cukup dipecah saat staging interaktif; **tidak perlu gabung commit**. |
| `README.md` | U0 `@@ -34 +34 @@` | Kalimat #14 memuat klausa #12: “menjalankan `db:seed` ulang juga tidak mengubah akun yang sudah ada” | Tidak bisa dipisah per-barisan | Tetap ditaruh di commit #14 karena kalimat itu mendukung klaim password bawaan; fakta idempotensi sudah tercakup penuh di hunk #12 (`@@ -25`, `@@ -27,2`, `@@ -30`). |
| `app/Livewire/Actions/InformationPage.php` | `@@ -5,6 +5,7 @@` dan `@@ -35,7 +37,7 @@` | perubahan lama pemilik (`Url::external`) | Ya | **Jangan dimasukkan** ke commit 6. Hanya `@@ -15,7 +16,8 @@` yang masuk. Ketiga hunk terpisah bersih, tidak menempel. |
| `config/hipmi.php` | seluruh file untracked | #12 + kunci `public_list_limit` (#17) | Tidak perlu | Instruksi eksplisit: masukkan utuh di commit 3. Bukan alasan untuk menggabungkan commit 3 dan 6. |

### Pemeriksaan file yang diminta

- `config/services.php`: `git diff -- config/services.php` **kosong** — sesuai syarat, tidak ada diff.
- `config/app.php`, `.env.example`, `app/Livewire/Actions/Admin/Audit.php`, `resources/views/livewire/admin/audit.blade.php`: hanya memuat hunk #20; **tidak ada perubahan lama pemilik** di dalamnya.
- `app/Livewire/Actions/Businesses.php`, `resources/views/livewire/home.blade.php`, `app/Livewire/Actions/Admin/Login.php`, `database/seeders/HipmiSeeder.php`, `tests/Feature/SeederIdempotencyTest.php`, `tests/Feature/PublicFormRateLimitTest.php`, `tests/Feature/SuperAdminRaceTest.php`, `.github/workflows/tests.yml`: hanya memuat hunk sesuai kelompoknya; tidak ada hunk pemilik yang menempel.

## Daftar hunk “tidak pasti”

- **Tidak ada** hunk pada 7 kelompok di atas yang ditandai tidak pasti.
- File markdown/`perbandingan/` untracked sengaja **tidak dipetakan** karena dilarang eksplisit, bukan karena asal-usulnya diragukan.
- Klausa `db:seed ulang juga tidak mengubah akun yang sudah ada` di README `@@ -34 +34 @@` sudah dijelaskan sebagai penempelan #12 di dalam hunk #14, bukan hunk yang tidak pasti.

## Commit yang harus digabung

- **Tidak ada.**
- Alasan: satu-satunya pertemuan antar-kelompok dalam satu hunk default (`README.md @@ -22,16 +22,16 @@`) masih bisa dipisah bersih pada baris konteks; `config/hipmi.php` sudah diinstruksikan masuk utuh ke commit 3.

## A. File untracked — pemetaan

**Sudah dipetakan (5 file):**

| File | Commit |
|---|---|
| `tests/Feature/LoginAuditTest.php` | 2 (#14) |
| `config/hipmi.php` | 3 (#12, utuh termasuk #17) |
| `tests/Feature/HomeMetricsTest.php` | 4 (#19) |
| `tests/Feature/AuditDisplayTimezoneTest.php` | 5 (#20) |
| `tests/Feature/PublicListLimitTest.php` | 6 (#17) |

**Untracked lain — tidak dipetakan, dikecualikan eksplisit (22 file):**

- `DIAGNOSIS_FLASH_STALE_REVIEW_HIPMI.md`
- `LAPORAN_AUDIT_ULANG_HIPMI.md`
- `LAPORAN_TANYA_JAWAB_FASE3_HIPMI.md`
- `RENCANA_COMMIT_FASE3_HIPMI.md`
- `RINGKASAN_EKSEKUSI_COMMIT_FASE3_HIPMI.md`
- `RINGKASAN_EKSEKUSI_COMMIT_HIPMI.md`
- `RINGKASAN_FASE3_AUDIT_HIPMI.md`
- `RINGKASAN_FASE4_BAGIAN2_DAN_FASE5_HIPMI.md`
- `RINGKASAN_PERBAIKAN_AUDIT_HIPMI.md`
- `RINGKASAN_PERBAIKAN_AUDIT_HIPMI_FASE2.md`
- `RINGKASAN_PERBAIKAN_FASE4_BAGIAN1_HIPMI.md`
- `RINGKASAN_PERBAIKAN_FLASH_ERROR_HIPMI.md`
- `RINGKASAN_PERBAIKAN_HAPUS_PENGAJUAN_HIPMI.md`
- `RINGKASAN_PERBAIKAN_LANJUTAN_12_HIPMI.md`
- `RINGKASAN_PERBAIKAN_LANJUTAN_FLASH_HIPMI.md`
- `RINGKASAN_RENCANA_COMMIT_HIPMI.md`
- `perbandingan/build.js`
- `perbandingan/hipmi-after.css`
- `perbandingan/hipmi-before.css`
- `perbandingan/panel.html`
- `perbandingan/sebelum.html`
- `perbandingan/sesudah.html`

Catatan: file `RENCANA_COMMIT_FASE4_DAN_FASE5_HIPMI.md` ini sendiri menjadi untracked baru setelah dibuat, dan sengaja tidak dimasukkan ke dalam daftar commit di atas karena merupakan artefak rencana, bukan perbaikan kode.

Tidak ada file implementasi audit untracked yang terlewat dari 7 commit.

## B. Posisi `node --check` di `tests.yml`

**Ya, sudah benar.** Urutannya:

1. `Setup Node` → `actions/setup-node@v4`, `node-version: '22'` (baris 29–33)
2. `Install Node Dependencies` → `npm i` (baris 35–36)
3. `Check HIPMI JS Syntax` → `node --check resources/js/hipmi.js` (baris 38–39)

Jadi langkah syntax check berada **setelah** Node dipasang dan setelah dependensi di-install. Versi action tidak diubah; tidak ada action pihak ketiga baru.

## C. Animasi `data-n` tanpa elemen metrik

**Aman.** Bukti dari kode:

- `resources/js/hipmi.js:15`: `$$` = `Array.from(root.querySelectorAll(selector))`.
- `resources/js/hipmi.js:840-865` (identik di `public/js/hipmi.js:840-865`): `$$('.met [data-n]').forEach(...)`.
- `resources/js/hipmi.js:944`: `countUp()` dipanggil tanpa syarat dari `boot()`.

Karena selector berbasis `querySelectorAll`, jika blok `.met` sudah dihapus oleh #19 maka hasilnya `NodeList` kosong → `Array.from(...)` menghasilkan `[]` → `forEach` tidak melakukan apa-apa. Tidak ada `document.querySelector('.met')` yang di-dereference tanpa pengecekan null. Tidak ada perubahan JS yang diperlukan.

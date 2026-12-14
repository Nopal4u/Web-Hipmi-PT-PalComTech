# Rencana Commit — Perbaikan Audit HIPMI

Tanggal: 28 Nov 2026  
Cabang: `fix/audit-hipmi-2026-11`  
Sumber: `git status` + `git diff` (dibaca saja). HEAD masih `d4a84f6`, jadi perubahan Fase 1/2 masih berada di working tree.

Rencana ini **hanya rencana**. Tidak ada `git add`, `git commit`, `git stash`, `git reset`, atau `git checkout` yang dijalankan.

## Urutan commit

`#3 → #1/#2 → #4 → #5 → #6 → #7 → #10 (logo) → UI hapus pengajuan`

Commit ke-8 (**UI hapus pengajuan**) belum dimasukkan karena belum ada perubahan kode/blade untuk itu.

## Tabel rencana commit

| # | File | Hunk (header diff) | Pemilik | Pesan commit |
|---|---|---|---|---|
| 1 | `resources/views/livewire/admin/audit.blade.php` | `@@ -67,6 +67,6 @@` → `$logs->links('pagination::hipmi')` | #3 | `fix(audit-#3): commit view paginasi hipmi untuk halaman Audit` |
| 1 | `resources/views/vendor/pagination/hipmi.blade.php` | File baru (untracked, seluruh isi) | #3 | ” |
| 2 | `app/Support/Media.php` | `@@ -45,12 +46,28 @@` → pagar `realpath()` + skip file tidak ada + `report()` di `delete()` | #1/#2 | `fix(audit-#1,#2): validasi path dan pagar Media::delete` |
| 2 | `app/Support/Rules.php` | `@@ -35,7 +35,7 @@` → regex `relativePath()` diperketat | #1/#2 | ” |
| 2 | `app/Livewire/Actions/Admin/Submissions.php` | `@@ -8,6 +8,7 @@` → `use App\Support\Rules;` | #1/#2 | ” |
| 2 | `app/Livewire/Actions/Admin/Submissions.php` | `@@ -141,10 +146,12 @@` → `'reviewPhotos.*' => Rules::relativePath()` + label | #1/#2 | ” |
| 2 | `app/Livewire/Actions/Admin/Info.php` | `@@ -9,7 +9,6 @@` → hapus `use ... Storage;` | #2 | ” |
| 2 | `app/Livewire/Actions/Admin/Info.php` | `@@ -56,7 +55,7 @@` → `'banner' => Rules::relativePath()` | #2 | ” |
| 2 | `app/Livewire/Actions/Admin/Info.php` | `@@ -87,10 +86,8 @@` → `Media::delete([$oldBanner])` | #2 | ” |
| 2 | `app/Livewire/Actions/Admin/Info.php` | `@@ -140,9 +137,7 @@` → `Media::delete([$banner])` | #2 | ” |
| 2 | `tests/Feature/PathTraversalProtectionTest.php` | File baru (untracked, seluruh isi) | #1/#2 | ” |
| 3 | `app/Livewire/Actions/Admin/Submissions.php` | `@@ -49,7 +50,11 @@` → guard hasil `publishSubmission()` di `approve()` | #4 | `fix(audit-#4): guard status dan klaim bersyarat saat approve pengajuan` |
| 3 | `app/Livewire/Actions/Admin/Submissions.php` | `@@ -179,13 +186,15 @@` → `$published` + pesan flash di `saveReview()` | #4 | ” |
| 3 | `app/Livewire/Actions/Admin/Submissions.php` | `@@ -196,12 +205,28 @@` → tanda tangan `bool`, klaim `WHERE status='menunggu'`, tautan bersyarat | #4 | ” |
| 3 | `tests/Feature/ApproveRaceTest.php` | `@@ -2,10 +2,12 @@` → import `BusinessPhoto`, `Livewire`, helper `photos` | #4 | ” |
| 3 | `tests/Feature/ApproveRaceTest.php` | `@@ -17,26 +19,117 @@` → helper `approvePublisher()` + 4 test approve/reject | #4 | ” |
| 4 | `app/Livewire/Actions/Admin/Settings.php` | `@@ -181,6 +181,26 @@` → cek duplikat `business_id` sebelum transaksi | #5 | `fix(audit-#5): tolak business_id duplikat sebelum impor cadangan` |
| 4 | `tests/Feature/BackupImportTest.php` | `@@ -107,3 +107,57 @@` → test duplikat `business_id` | #5 | ” |
| 5 | `app/Livewire/Actions/Admin/Info.php` | `@@ -203,6 +198,7 @@` → `previous_status` di `export()` | #6 | `fix(audit-#6): pertahankan previous_status saat ekspor impor informasi` |
| 5 | `app/Livewire/Actions/Admin/Info.php` | `@@ -271,6 +267,7 @@` → `previous_status` di map import | #6 | ” |
| 5 | `app/Support/Rules.php` | `@@ -129,6 +129,7 @@` → aturan `previous_status` di `informationRow()` | #6 | ” |
| 5 | `app/Livewire/Actions/Admin/Settings.php` | `@@ -266,7 +286,7 @@` → `previous_status` di `pickFields()` information | #6 | ” |
| 5 | `tests/Feature/InformationStatusToggleTest.php` | `@@ -1,8 +1,10 @@` → import `Settings`, `UploadedFile` | #6 | ” |
| 5 | `tests/Feature/InformationStatusToggleTest.php` | `@@ -50,3 +52,73 @@` → 2 test round-trip | #6 | ” |
| 6 | `app/Livewire/Actions/Join.php` | `@@ -28,14 +28,6 @@` → hapus `tooManyAttempts()` awal | #7 | `fix(audit-#7): hit rate limiter sebelum tulis data form publik` |
| 6 | `app/Livewire/Actions/Join.php` | `@@ -56,6 +48,16 @@` → `hit(...) > 3` sebelum `Registration::create()` | #7 | ” |
| 6 | `app/Livewire/Actions/Join.php` | `@@ -68,8 +70,6 @@` → hapus `hit()` lama | #7 | ” |
| 6 | `app/Livewire/Actions/Businesses.php` | `@@ -88,14 +88,6 @@` → hapus `tooManyAttempts()` awal | #7 | ” |
| 6 | `app/Livewire/Actions/Businesses.php` | `@@ -127,6 +119,16 @@` → `hit(...) > 3` sebelum `Media::transactionWithFiles()` | #7 | ” |
| 6 | `app/Livewire/Actions/Businesses.php` | `@@ -149,8 +151,6 @@` → hapus `hit()` lama | #7 | ” |
| 6 | `tests/Feature/PublicFormRateLimitTest.php` | `@@ -4,6 +4,8 @@` → import `DB`, `RateLimiter` | #7 | ” |
| 6 | `tests/Feature/PublicFormRateLimitTest.php` | `@@ -63,3 +65,81 @@` → 2 test dua instance/IP sama | #7 | ” |
| 7 | `app/Support/Media.php` | `@@ -2,6 +2,7 @@` → `use App\Models\Business;` | #10 (logo) | `fix(audit-#10): lindungi logo usaha saat hapus pengajuan` |
| 7 | `app/Support/Media.php` | `@@ -78,7 +95,10 @@` → `Business::query()->pluck('logo')` masuk `referencedBusinessPaths()` | #10 (logo) | ” |
| 7 | `tests/Feature/SubmissionDeleteTest.php` | File baru (untracked, seluruh isi) | #10 (logo) | ” |
| 8 | `resources/views/livewire/admin/submissions.blade.php` | Tidak ada hunk UI hapus pengajuan untuk status `disetujui` | — | **Belum dikerjakan; tidak dimasukkan rencana** |

## Hunk “tidak pasti”

| File | Hunk | Penilaian |
|---|---|---|
| `resources/views/livewire/admin/submissions.blade.php` | `@@ -36,14 +36,16 @@` → menambah `title="Klik untuk pratinjau"`, `data-lightbox="submission-photo"`, `style="cursor:zoom-in"` pada `<img>` pratinjau foto | **Tidak pasti.** Isinya hanya atribut lightbox, bukan tombol/UI hapus pengajuan. Kemungkinan besar perubahan lama pemilik project. Jangan dimasukkan ke commit #4 maupun #8. |

Tidak ada hunk “tidak pasti” pada `Submissions.php`, `Info.php`, `Settings.php`, `Media.php`, `Rules.php`, `Join.php`, `Businesses.php`, `audit.blade.php`, atau test-test di atas: semua hunk pada file-file itu cocok dengan perbaikan yang dikerjakan.

## Hunk yang tidak bisa dipisah per temuan

**Tidak ada hunk yang menggabungkan dua kelompok berbeda dalam satu hunk.** Semua file yang memuat lebih dari satu kelompok (`Media.php`, `Rules.php`, `Submissions.php`, `Info.php`, `Settings.php`) memiliki hunk terpisah, sehingga bisa dipisah dengan `git add -p` per hunk.

Yang harus tetap **satu commit karena saling bergantung dalam satu kelompok**:

- Commit 1: `audit.blade.php` + file baru `hipmi.blade.php` (#3).
- Commit 2: import `Rules` + validasi `reviewPhotos.*` di `Submissions.php` (#1/#2); hunk banner di `Info.php` (#2); hapus import `Storage` ikut hunk `Media::delete()` (#2).
- Commit 3: `approve()`, `saveReview()`, dan `publishSubmission()` di `Submissions.php` harus satu commit #4 — signature `bool` dipakai dua pemanggilnya.
- Commit 5: `export()` + map import + `Rules::informationRow()` + `pickFields()` harus satu commit #6; test round-trip menguji keempatnya sekaligus.
- Commit 6: pasangan “hapus `tooManyAttempts()`”, “tambah `hit()` sebelum tulis”, dan “hapus `hit()` lama” di masing-masing `Join.php` / `Businesses.php` harus satu commit #7.
- Commit 7: import `Business` + `referencedBusinessPaths()` di `Media.php` harus satu commit #10.

## Sengaja tidak dimasukkan

- `RINGKASAN_*.md`
- `LAPORAN_AUDIT_ULANG_HIPMI.md`
- `PERBAIKAN_AUDIT_ULANG_HIPMI.md`
- Direktori `perbandingan/`
- ~60 file modifikasi/delete milik pemilik project lainnya

## Catatan

- Tombol Hapus untuk pengajuan berstatus `disetujui` belum tersedia di blade; status itu masih memakai tombol `Tolak / Hapus` yang memanggil `reject()` dan menarik usaha dari katalog.
- Satu-satunya hunk blade yang terlihat adalah hunk lightbox yang ditandai “tidak pasti” di atas.
- Terakhir terverifikasi: `php artisan test` → **108 passed (351 assertions), 0 failed**.

## Berhenti

Tidak lanjut ke Fase 3. Rencana ini hanya disusun; commit dilakukan oleh pemilik project.

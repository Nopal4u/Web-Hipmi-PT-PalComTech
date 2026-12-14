# Ringkasan Fase 3 Audit HIPMI

Status: **selesai semua** — #8, #9, #11, #15, #16, #10.  
Test: **108 → 112 → 113 → 119 → 120 → 126 → 132 passed (458 assertions), 0 failed**.  
HEAD tetap `1b9dd49`, **belum ada commit**.

| # | Temuan | Bukti gagal | Perubahan inti | Test | Hasil | Commit usulan |
|---|---|---|---|---|---|---|
| 8 | Paginasi admin hilang search/filter | `MethodNotFoundException: gotoPage` | Tambah `WithPagination` di 4 komponen admin; blade tidak diubah | `AdminPaginationStateTest` (4) | 112 passed | `fix(audit-#8): pertahankan state search/filter saat paginasi admin` |
| 9 | Restore timpa timestamp | Expected `2026-01-02 03:04:05`, actual `2026-01-04 10:00:00` | Helper `restoreTimestamps()` di `Settings.php` untuk parent + child foto | `BackupTimestampRestoreTest` (1) | 113 passed | `fix(audit-#9): pertahankan timestamp asli saat impor cadangan` |
| 11 | Validasi impor longgar | `20X6`, `VII`, `70000`, numeral duplikat diterima | `Rules.php`, `Team.php`, `Settings.php`: year 4 digit, batas smallint, divisi ada, numeral unik | `ImportValidationStrictnessTest` (6) | 119 passed | `fix(audit-#11): samakan validasi impor struktur dan cadangan dengan batas form` |
| 15 | Review tertimpa request lain | Expected tulisan kedua, actual tulisan pertama + foto yatim | Conditional `update()` di `saveReview()` + cleanup file saat stale | `ReviewRaceTest` (1) | 120 passed | `fix(audit-#15): klaim bersyarat saat simpan review admin` |
| 16 | Toggle/tambah pengurus tidak atomik | 6 duplikat log/baris | Conditional update di Info/Registrations/Programs/Businesses + `Cache::lock()` di `Team.php` | `AdminToggleRaceTest` (6) | 126 passed | `fix(audit-#16): pagar update bersyarat dan kunci tambah pengurus` |
| 10 | File yatim | 6 gagal: banner/foto shared hilang, file lama tersisa | `Media::transactionWithFiles()` + `Media::delete($paths, $keep)` di Info/Gallery/Submissions/Settings | `FileLifecycleAuditTest` (6) | 132 passed | `fix(audit-#10): bersihkan file yatim dengan transaksi dan daftar referensi` |

## File test baru

- `tests/Feature/AdminPaginationStateTest.php`
- `tests/Feature/BackupTimestampRestoreTest.php`
- `tests/Feature/ImportValidationStrictnessTest.php`
- `tests/Feature/ReviewRaceTest.php`
- `tests/Feature/AdminToggleRaceTest.php`
- `tests/Feature/FileLifecycleAuditTest.php`

## Catatan penting

- Urutan dikerjakan sesuai permintaan: **#8 → #9 → #11 → #15 → #16 → #10**.
- Test-failing-first dilakukan tiap temuan; semua reproduksi **benar gagal** sebelum fix.
- Tidak ada `git add`/`commit`/`stash`/`reset`/`checkout`/`restore`, push, amend, rebase, clean, atau Pint massal.
- `Team.php` tidak direnfaktor; hanya patch minimal untuk #11/#16.
- Hunk lightbox pemilik di `resources/views/livewire/admin/submissions.blade.php` tidak disentuh.
- `businesses.logo` di `Media::referencedBusinessPaths()` sudah ter-commit; tidak dikerjakan ulang.
- Concurrency tests memakai `DB::listen()` satu interupsi di SQLite; bukan bukti row-lock MySQL sungguhan.
- Test lock #16 eksplisit memakai `config(['cache.default' => 'database'])` karena `phpunit.xml` mengoverride ke `array`.
- `php -l` bersih pada file PHP yang diubah.
- Belum lanjut ke Fase 4.

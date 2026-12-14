# Rencana Commit Fase 3 Audit HIPMI

Read-only planning; tidak ada operasi git mutating dan tidak ada file yang diubah.
Cabang `fix/audit-hipmi-2026-11`, HEAD `1b9dd49`, baseline 136 test.

## Commit 1 — paginasi (#8)

`fix(audit-#8): paginasi stateful pada empat daftar admin`

| File | Hunk | Pemilik |
|---|---|---|
| `app/Livewire/Actions/Admin/Businesses.php` | `@@ -14,4 +14,5 @@`, `@@ -22,4 +23,6 @@` | #8 |
| `app/Livewire/Actions/Admin/Info.php` | `@@ -13,4 +13,5 @@`, `@@ -21,4 +22,6 @@` | #8 |
| `app/Livewire/Actions/Admin/Registrations.php` | `@@ -8,4 +8,5 @@`, `@@ -14,4 +15,6 @@` | #8 |
| `app/Livewire/Actions/Admin/Submissions.php` | `@@ -12,6 +12,8 @@` (baris `WithPagination`), `@@ -22,8 +24,14 @@` (baris `use WithPagination;`) | #8 + #15 dalam satu hunk, dapat dipisah via `git add -p` → `s` |
| `tests/Feature/AdminPaginationStateTest.php` | untracked, stage utuh | #8 |

## Commit 2 — timestamp cadangan (#9)

`fix(audit-#9): pertahankan created_at/updated_at saat impor cadangan`

| File | Hunk | Pemilik |
|---|---|---|
| `app/Livewire/Actions/Admin/Settings.php` | `@@ -255,4 +276,5 @@`, `@@ -269,5 +291,6 @@`, `@@ -282,5 +305,6 @@`, `@@ -292,5 +316,6 @@`, `@@ -299,13 +324,15 @@`, `@@ -318,4 +345,5 @@`, `@@ -324,9 +352,10 @@`, sebagian `@@ -341,14 +370,18 @@`, `@@ -371,4 +422,18 @@` (`restoreTimestamps()`) | #9 |
| `tests/Feature/BackupTimestampRestoreTest.php` | untracked, stage utuh | #9 |

## Commit 3 — validasi impor ketat (#11)

`fix(audit-#11): perketat validasi impor struktur dan cadangan`

| File | Hunk | Pemilik |
|---|---|---|
| `app/Support/Rules.php` | `@@ -78,5 +78,9 @@`, `@@ -88,5 +92,5 @@`, `@@ -104,5 +108,5 @@`, `@@ -118,5 +122,5 @@`, `@@ -151,5 +155,5 @@`, `@@ -168,5 +172,5 @@` | #11 |
| `app/Livewire/Actions/Admin/Team.php` | `@@ -507,4 +532,18 @@` | #11 |
| `app/Livewire/Actions/Admin/Settings.php` | sebagian `@@ -202,5 +202,26 @@` (blok numeral ganda) | #11 + #10 menempel, tidak bisa dipisah bersih → lihat "Commit yang digabung" |
| `tests/Feature/ImportValidationStrictnessTest.php` | untracked, stage utuh | #11 |

## Commit 4 — review usang (#15)

`fix(audit-#15): cegah review usang menimpa simpanan admin lain`

| File | Hunk | Pemilik |
|---|---|---|
| `app/Livewire/Actions/Admin/Submissions.php` | `@@ -12,6 +12,8 @@` (baris `Locked`), `@@ -22,8 +24,14 @@` (properti `reviewVersion`), `@@ -119,5 +127,6 @@`, `@@ -125,4 +134,5 @@`, `@@ -159,26 +169,54 @@` (termasuk `addError('review')`) | #15; hunk pesan tidak bisa dipisah bersih, dilipat ke sini |
| `resources/views/livewire/admin/submissions.blade.php` | `@@ -22,4 +22,8 @@` (`@error('review')`) hanya ini | #15 |
| `tests/Feature/ReviewRaceTest.php` | untracked, stage utuh | #15 |

## Commit 5 — update bersyarat & lock (#16)

`fix(audit-#16): update bersyarat dan kunci konkurensi aksi admin`

| File | Hunk | Pemilik |
|---|---|---|
| `app/Livewire/Actions/Admin/Info.php` | `@@ -175,15 +188,23 @@` | #16 |
| `app/Livewire/Actions/Admin/Registrations.php` | `@@ -29,5 +32,13 @@` | #16 |
| `app/Livewire/Actions/Admin/Programs.php` | `@@ -93,5 +93,9 @@` | #16 |
| `app/Livewire/Actions/Admin/Businesses.php` | `@@ -146,5 +149,12 @@` | #16 |
| `app/Livewire/Actions/Admin/Team.php` | `@@ -10,4 +10,5 @@`, `@@ -363,14 +364,26 @@`, `@@ -383,15 +396,27 @@` (keduanya termasuk `addError('teamLock')`) | #16; hunk pesan tidak bisa dipisah bersih, dilipat ke sini |
| `resources/views/livewire/admin/team.blade.php` | hanya `@error('teamLock')` di dalam `@@ -186,3 +193,56 @@` (dapat dipisah dari hunk pemilik lewat `s`) | #16 |
| `tests/Feature/AdminToggleRaceTest.php` | untracked, stage utuh | #16 |
| `tests/Feature/VisibleFailureTest.php` | untracked, stage utuh | #15 + #16 → diletakkan di sini sesuai instruksi |

## Commit 6 — cleanup file (#10)

`fix(audit-#10): bersihkan file lama hanya setelah transaksi aman`

| File | Hunk | Pemilik |
|---|---|---|
| `app/Livewire/Actions/Admin/Info.php` | `@@ -75,28 +78,38 @@`, `@@ -138,5 +151,5 @@` | #10 |
| `app/Livewire/Actions/Admin/Gallery.php` | `@@ -122,5 +122,5 @@`, `@@ -170,5 +170,5 @@` | #10 |
| `app/Livewire/Actions/Admin/Submissions.php` | `@@ -213,5 +251,7 @@`, `@@ -246,4 +286,5 @@`, `@@ -271,4 +312,10 @@` | #10 |
| `app/Livewire/Actions/Admin/Settings.php` | `@@ -16,7 +16,7 @@`, sebagian `@@ -202,5 +202,26 @@`, bagian `Media::delete(...)` dalam `@@ -341,14 +370,18 @@`, `@@ -365,4 +398,22 @@` | #10 (hunk `@@ -202` menempel dengan #11) |
| `tests/Feature/FileLifecycleAuditTest.php` | untracked, stage utuh | #10 |

## Hunk tidak pasti / milik pemilik

| File | Hunk | Keterangan |
|---|---|---|
| `resources/views/components/layouts/admin.blade.php` | `@@ -29,5 +29,8 @@`, `@@ -50,4 +53,9 @@`, `@@ -80,8 +88,10 @@` | Milik pemilik: cache-buster, script sidebar collapse, tombol collapse, `<dialog id="dlg">`. Tidak ada sisa hunk kita. Tidak masuk commit. |
| `resources/views/livewire/admin/submissions.blade.php` | `@@ -37,5 +41,6 @@`, `@@ -44,5 +49,6 @@` | Milik pemilik: hunk lightbox. Tidak masuk commit. |
| `resources/views/livewire/admin/team.blade.php` | `@@ -123,3 +123,3 @@`, `@@ -130,44 +130,51 @@`, ekor `@@ -186,3 +193,56 @@` (blok `<template>` mods/Alpine, `modsEpoch`) | Milik pemilik. `@error('teamLock')` kita ada di hunk yang sama dengan blok `<template>`, tetapi dipisahkan oleh baris konteks unchanged `</div>` → dapat dipilah dengan `git add -p` → `s`. |
| `app/Livewire/Actions/Admin/Team.php` | — | Tidak ada hunk yang ditandai milik pemilik; keempat hunk cocok dengan #11/#16. |

## Commit yang harus digabung / tidak bisa dipisah bersih

1. **Commit 7 dihilangkan.** `addError` di `Submissions.php` (`@@ -159,26 +169,54 @@`) berada di dalam hunk #15 yang sama; `addError('teamLock')` di `Team.php` (`@@ -363,14 +364,26 @@` dan `@@ -383,15 +396,27 @@`) berada di dalam cabang `if (! $lock->get())` yang sama dengan #16. Tidak ada baris konteks unchanged yang memisahkan. Pesan dilipat ke commit 4 dan 5; `VisibleFailureTest.php` diletakkan di commit 5.
2. **`Settings.php @@ -202,5 +202,26 @@`** berisi validasi numeral ganda (#11) dan pergantian `DB::transaction` → `Media::transactionWithFiles` + `$oldPaths` (#10) dalam satu rentang tambahan tanpa baris konteks di antaranya. Usul: gabungkan commit 3 dan 6 menjadi `fix(audit-#11,#10): perketat impor dan amankan cleanup file`. Alternatif: `git add -p` mode `e` (edit hunk manual), lebih rentan salah potong.
3. `Submissions.php @@ -12,6 +12,8 @@` dan `@@ -22,8 +24,14 @@` juga memuat #8 + #15, tetapi ada baris konteks unchanged di antaranya → dapat dipisah dengan `s`; tidak perlu digabung.

## File Fase 3 lain di luar daftar

- `app/Livewire/Actions/Admin/Audit.php` menambahkan `WithPagination` (`@@ -8,2 +8,3 @@`, `@@ -13,2 +14,3 @@`). Tampak sejenis #8, tetapi tidak ada dalam daftar empat komponen yang diberikan; tidak dimasukkan ke rencana.
- File lain yang tidak dimasukkan dan tidak ditebak ownership-nya: `Overview.php`, `Home.php`, `InformationPage.php`, `User.php`, `routes/web.php`, `public/{css,js}/hipmi.*`, `resources/{css,js}/hipmi.*`, `admin-metrics.blade.php`, `admin-sidebar.blade.php`, layout `admin-guest`/`app`, `overview.blade.php`, `businesses.blade.php`, `information-page.blade.php`, `team.blade.php`, `slider.blade.php`, file-file yang dihapus (auth/Flux/settings/views), serta `RINGKASAN_*.md`, `LAPORAN_*.md`, `DIAGNOSIS_*.md`, `perbandingan/`.

## Pemeriksaan tambahan

- **A.** Tidak ada `session()->flash('error', ...)`, `with('error', ...)`, atau `session('error')` di `Submissions.php`, `Team.php`, dan layout admin (grep: no matches).
- **B.** `tests/Feature/FailureFlashTest.php` tidak ada di working tree (`Test-Path` = `False`, tidak muncul di `git status`).

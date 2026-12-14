# Ringkasan Perbaikan Audit HIPMI PT PalComTech — Fase 2

Tanggal: 27 Nov 2026  
Cabang: `fix/audit-hipmi-2026-11` (HEAD `d4a84f6`)  
Lingkup: **Fase 2 saja** — temuan **#4, #5, #6, #7**. Fase 3 belum dimulai.

## Ringkasan eksekutif

- Keempat temuan Must fix tersisa sudah diperbaiki dengan pendekatan **reproduksi gagal lebih dulu**, lalu perbaikan minimal.
- Test baru/changed: 7 test. Baseline sebelum Fase 2 adalah **96 passed**; akhir **102 passed (320 assertions), 0 failed**.
- `php artisan test` dijalankan setelah setiap temuan: **97 → 98 → 100 → 102 passed**.
- `php artisan optimize:clear` juga dijalankan di akhir.
- Tidak ada `git add`, `git commit`, `git stash`, `git reset`, Pint massal, refaktor `Team.php`, atau perubahan pada ~60 file modifikasi milik owner. Fase 1 tidak dibuka kembali.

---

## Hasil per temuan

### #4 — Race approve/reject membuat usaha dan foto duplikat

| Item | Hasil |
|---|---|
| Status | **Selesai** (dengan catatan batas pembuktian di bawah) |
| Bukti reproduksi | Test lama hanya menghitung `Business`, jadi lolos. Test yang diperbaiki gagal: `Failed asserting that two arrays are identical` — ID foto `1,2` berubah jadi `3,4` setelah approve basi kedua. Skenario approve-vs-reject gagal: status akhir `disetujui`, padahal harus `ditolak`. |
| Perbaikan | Guard status di dalam transaksi + klaim bersyarat `WHERE status = 'menunggu'`. Status diklaim sebelum katalog ditulis. Penautan `business_id` juga bersyarat; bila status berubah saat transaksi berjalan, transaksi dibatalkan. `publishSubmission()` kini mengembalikan `bool`, sehingga `approve()` tidak mencatat audit/flash sukses palsu. `saveReview()` memanggil dengan `$allowApproved = true` supaya pembaruan katalog pada pengajuan sudah disetujui tetap berjalan. |
| File diubah | `app/Livewire/Actions/Admin/Submissions.php`, `tests/Feature/ApproveRaceTest.php` |
| Test ditambah | `approve dengan state basi tidak membuat usaha duplikat` (ditulis ulang: cek status akhir, `business_id`, `is_active`, ID foto tidak berubah), `approve basi setelah reject tidak menghidupkan pengajuan yang ditolak` (baru) |
| Hasil test | Sebelum: **2 failed (8 assertions)**. Sesudah: **2 passed (11 assertions)**. Suite: **97 passed**. |
| Pesan commit | `fix(audit-#4): guard status dan klaim bersyarat saat approve pengajuan` |

### #5 — Impor cadangan 500 karena `business_id` duplikat

| Item | Hasil |
|---|---|
| Status | **Selesai** |
| Bukti reproduksi | Test gagal dengan `UniqueConstraintViolationException`, `SQLSTATE[23000] ... UNIQUE constraint failed: business_submissions.business_id`. Transaksi sudah menghapus data lama sebelum menabrak index unik — persis dampak HTTP 500 di laporan. |
| Perbaikan | Cek duplikat `business_id` dari `payload['submissions']` **sebelum** `DB::transaction()`, lalu `addError('backupFile', ...)` berisi daftar ID ganda dan `$this->reset('backupFile')`. Data lama tidak tersentuh. |
| File diubah | `app/Livewire/Actions/Admin/Settings.php`, `tests/Feature/BackupImportTest.php` |
| Test ditambah | `business_id ganda di cadangan ditolak sebelum data diubah` — memeriksa pesan mengandung `business_id`/`7001` dan data lama masih utuh. |
| Hasil test | Sebelum: **1 failed, 0 assertions** (exception). Sesudah: **2 passed (25 assertions)**. Suite: **98 passed**. |
| Pesan commit | `fix(audit-#5): tolak business_id duplikat sebelum impor cadangan` |

### #6 — `previous_status` hilang setelah ekspor/impor

| Item | Hasil |
|---|---|
| Status | **Selesai** |
| Bukti reproduksi | Round-trip informasi gagal: `Failed asserting that an array has the key 'previous_status'`. Round-trip cadangan pengaturan gagal: `Failed asserting that null is identical to 'segera'`. Toggle "Aktifkan" mengembalikan `buka`, bukan `segera`. |
| Perbaikan | `previous_status` ditambahkan di keempat titik: map `Info::export()`, aturan `Rules::informationRow()` (nullable, `in:` daftar `Information::STATUSES`), map impor `Info::import()`, dan `pickFields()` untuk `information` di `Settings.php`. |
| File diubah | `app/Livewire/Actions/Admin/Info.php`, `app/Support/Rules.php`, `app/Livewire/Actions/Admin/Settings.php`, `tests/Feature/InformationStatusToggleTest.php` |
| Test ditambah | `ekspor lalu impor informasi mempertahankan previous_status saat toggle`, `cadangan pengaturan memulihkan previous_status informasi` — keduanya ekspor → hapus data → impor → toggle. |
| Hasil test | Sebelum: **2 failed, 3 passed**. Sesudah: **5 passed (15 assertions)**. Suite: **100 passed**. |
| Pesan commit | `fix(audit-#6): pertahankan previous_status saat ekspor impor informasi` |

### #7 — Submit paralel form publik membuat duplikat

| Item | Hasil |
|---|---|
| Status | **Selesai** (dengan catatan batas pembuktian di bawah) |
| Bukti reproduksi | Dua instance `Livewire::test` dengan IP sama, submit kedua disela tepat saat submit pertama menulis (`DB::listen` pada `insert`). Kode lama: instance kedua **tanpa error** dan dua baris masuk — untuk pendaftaran maupun pengajuan usaha. |
| Perbaikan | `RateLimiter::hit($key, 300)` dipanggil **setelah validasi dan sebelum tulis**, dan nilai kembaliannya (`> 3`) yang menentukan penolakan. Pemeriksaan `tooManyAttempts()` yang lama dan `hit()` di setelah tulis dihapus. Validasi tetap didahulukan agar percobaan gagal tidak menghabiskan jatah (test lama tetap hijau). |
| File diubah | `app/Livewire/Actions/Join.php`, `app/Livewire/Actions/Businesses.php`, `tests/Feature/PublicFormRateLimitTest.php` |
| Test ditambah | `dua instance form pendaftaran dengan IP sama tidak bisa menulis bersamaan`, `dua instance form pengajuan usaha dengan IP sama tidak bisa menulis bersamaan` — keduanya memakai instance komponen terpisah dan IP sama. |
| Hasil test | Sebelum: **2 failed, 2 passed** (`Component has no errors`). Sesudah: **4 passed (32 assertions)**. Suite: **102 passed**. |
| Pesan commit | `fix(audit-#7): hit rate limiter sebelum tulis data form publik` |

---

## Ringkasan perubahan kode

**`app/Livewire/Actions/Admin/Submissions.php`**
- `publishSubmission($submission, bool $allowApproved = false): bool`: baca ulang + `lockForUpdate()`, lalu klaim `status = 'disetujui'` hanya bila `status = 'menunggu'`. Status `ditolak` atau klaim yang diambil request lain → `false`.
- Penautan akhir memakai `UPDATE ... WHERE status = 'disetujui'`; bila gagal, `RuntimeException` menggulingkan transaksi.
- `approve()` hanya mencatat `AuditLog`/flash sukses bila publish berhasil. `saveReview()` memakai `$allowApproved = true` dan pesan flash menyesuaikan bila publish gagal.

**`app/Livewire/Actions/Admin/Settings.php`**
- Guard duplikat `business_id` sebelum transaksi.
- `pickFields()` untuk `information` menyertakan `previous_status`.

**`app/Livewire/Actions/Admin/Info.php`**
- Ekspor dan impor menyertakan `previous_status`.

**`app/Support/Rules.php`**
- `informationRow()` menyertakan aturan `previous_status` yang sama dengan `status`.

**`app/Livewire/Actions/Join.php` dan `app/Livewire/Actions/Businesses.php`**
- `hit()` sebelum `Registration::create()` / `Media::transactionWithFiles()`; hasil `hit()` yang menentukan `ValidationException`.

---

## Hasil test akhir

```
Tests:    102 passed (320 assertions)
Duration: ~17.25s
```

`php artisan optimize:clear` → config/cache/compiled/events/routes/views dibersihkan, tanpa error.

Rincian per tahap:

| Setelah | Hasil `php artisan test` |
|---|---|
| #4 | 97 passed (288 assertions) |
| #5 | 98 passed (298 assertions) |
| #6 | 100 passed (308 assertions) |
| #7 (akhir) | 102 passed (320 assertions) |

---

## Catatan, perbedaan dengan laporan, dan hal yang diragukan

1. **#4 — batas pembuktian race.** SQLite lokal tidak menghormati `lockForUpdate()`. Test di SQLite hanya membuktikan **guard logika** (klaim bersyarat, status akhir, `is_active`, foto tidak dibuat ulang, dan approve basi setelah reject tidak menghidupkan data). Race sungguhan dengan dua koneksi paralel hanya bisa dibuktikan di MySQL produksi/staging. Disarankan verifikasi dengan dua request konkuren di MySQL sebelum deploy.
2. **#4 — status antara.** Karena `BusinessSubmission::STATUSES` hanya `menunggu`/`disetujui`/`ditolak`, klaim memakai `disetujui` sebelum `business_id` diisi, masih di dalam transaksi yang sama. Jika transaksi gagal, klaim ikut guling. `reject()` sengaja tidak dibatasi hanya ke `menunggu` (tombol tersedia untuk `disetujui`), sehingga alur reject-after-approve tetap berfungsi.
3. **#5 — dampak sesuai laporan.** Tidak seperti temuan Fase 1 yang lebih ringan, #5 benar-benar reproducibly menghasilkan exception 500 dan data lama terhapus. Perbaikan sekarang menolak lebih awal dengan pesan yang menyebut ID ganda.
4. **#6 — laporan akurat.** Empat titik memang semuanya perlu diubah. Cadangan `Settings::export()` sudah menyertakan field karena memakai `toArray()`, yang hilang adalah `pickFields()` saat impor; ekspor `Info::export()` benar-benar tidak memuat field.
5. **#7 — pilihan penempatan `hit()`.** Panduan menuliskan `hit()` sebelum validasi, tetapi test lama mensyaratkan "percobaan gagal tidak menghabiskan jatah". Saya menempatkan `hit()` **setelah validasi tetapi sebelum tulis**: tetap memenuhi syarat utama (sebelum data ditulis, hasil sebagai penentu) dan tidak merusak test lama. Dampaknya: request dengan input invalid tetap tidak dihitung.
6. **#7 — jaminan DB tidak ditambahkan.** Opsi opsional `dedupe_key` dengan unique index tidak dikerjakan karena memerlukan migrasi/kolom baru di luar perbaikan minimal. Jika cache RateLimiter tidak bersama (multi-node tanpa shared cache), duplikat lintas node masih memungkinkan; perlu diputuskan terpisah.
7. User menyatakan Fase 1 sudah di-commit, tetapi saat Fase 2 dimulai `git log --oneline -3` masih menunjukkan HEAD `d4a84f6` dan file Fase 1 masih modified/untracked. Saya tidak membuka kembali #1/#2/#3 dan tidak menjalankan operasi git apa pun.
8. ~60 file modifikasi/delete milik owner tidak disentuh, di-revert, atau di-format.

---

## Yang belum dilakukan

Fase 3 dan seterusnya dari `D:\PERBAIKAN_AUDIT_ULANG_HIPMI.md` **tidak dimulai**, termasuk #8–#20.

## File terkait

- `D:\PERBAIKAN_AUDIT_ULANG_HIPMI.md` — panduan perbaikan.
- `LAPORAN_AUDIT_ULANG_HIPMI.md` — sumber kebenaran 20 temuan audit.
- `RINGKASAN_PERBAIKAN_AUDIT_HIPMI.md` — ringkasan Fase 1.
- `RINGKASAN_PERBAIKAN_AUDIT_HIPMI_FASE2.md` — ringkasan ini.

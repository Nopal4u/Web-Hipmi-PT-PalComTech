# Ringkasan Perbaikan Lanjutan #15 & #16

## Bukti gagal sebelum perbaikan
`php artisan test --filter=VisibleFailureTest` → **3 failed, 1 passed**:

- form review usang → `Component has no errors.` (B masih menimpa A)
- lock dosen gagal → `Component has no errors.`
- lock anggota gagal → `Component has no errors.`
- review mutakhir → passed (test pengaman, sudah benar sebelum perbaikan)

## File diubah

- `app/Livewire/Actions/Admin/Submissions.php`
  - `#[Locked] ?string $reviewVersion` diisi dari `updated_at` saat `review()` dibuka, direset di `cancelReview()`.
  - Pengecekan versi ditaruh di dalam transaksi setelah `lockForUpdate()`.
  - Catch kini `$this->addError('review', ...)`.
  - Semua `flash('status', ...)` lama tidak diubah; pengecekan lama (`$original…` + klaim bersyarat) tetap dipertahankan sebagai pagar kedua.
- `resources/views/livewire/admin/submissions.blade.php`
  - Blok merah `@error('review')` (4 baris) di dalam panel review, dekat header. Hunk lightbox tidak disentuh.
- `app/Livewire/Actions/Admin/Team.php`
  - Kedua cabang lock gagal kini `$this->addError('teamLock', ...)`, tetap `get()` non-blocking.
- `resources/views/livewire/admin/team.blade.php`
  - Blok merah `@error('teamLock')` setelah loop grup.
- `resources/views/components/layouts/admin.blade.php`
  - Hanya menghapus 5 baris `@if (session('error'))` yang dulu ditambahkan.

## Perubahan lama pemilik yang sudah ada sebelumnya

- `resources/views/components/layouts/admin.blade.php`: cache-buster CSS/JS, script sidebar collapse, tombol collapse, `<dialog id="dlg">` — masih utuh.
- `resources/views/livewire/admin/submissions.blade.php`: hunk lightbox — masih utuh, tidak disentuh.
- `resources/views/livewire/admin/team.blade.php`: perubahan lama (template mods/Alpine, `modsEpoch`) — tidak diubah.
- `Submissions.php` dan `Team.php` juga sudah memuat pekerjaan Fase 3 yang belum ter-commit; perubahan baru hanya ditambahkan di atasnya.

## Test

- Ditambah: `tests/Feature/VisibleFailureTest.php` (4 test, memakai `assertHasErrors`/`assertSee`, tidak memeriksa session flash).
- Dihapus: `tests/Feature/FailureFlashTest.php`.

## Hasil

`php artisan test`: **136 passed (480 assertions)** — baseline 132 + 4 test baru. `ReviewRaceTest` dan test lama lain tetap hijau tanpa diubah.

## Hal yang diragukan / dicatat

- Pengecekan versi hanya aktif bila `$reviewVersion` terisi lewat `review()`. Test lama yang langsung `set('reviewingId', ...)` melewati pagar ini (sengaja dijaga agar test lama tidak perlu diubah).
- Perbandingan memakai `toDateTimeString()` (presisi detik); dua simpanan dalam detik yang sama masih bisa terlewat. Test baru memakai `Carbon::setTestNow()` agar beda waktu deterministik.
- Tidak ada uji browser dua tab ulang; verifikasi lewat render komponen Livewire.
- Pesan hijau `session('status')` "Perubahan pengajuan disimpan." sengaja tidak disentuh sesuai cakupan.

## Usulan pesan commit

- `fix(audit-#15): deteksi review usang saat form dibuka dan tampilkan pesan di komponen`
- `fix(audit-#16): tampilkan pesan kegagalan lock pada komponen pengurus`

Tidak ada `git add/commit/stash/reset/checkout/restore`, tanpa Pint massal, dan tidak ada commit.

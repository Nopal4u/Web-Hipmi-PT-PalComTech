# Ringkasan Perbaikan Flash Error (#15 & #16)

## Tujuan
Memperbaiki dua pesan kegagalan: flash stale review yang tampak seperti sukses, dan lock gagal yang tidak menampilkan pesan sama sekali.

## Perubahan

### #15 — Flash stale review tampak sukses
- `app/Livewire/Actions/Admin/Submissions.php`
  - Catch `\RuntimeException` di `saveReview()` mengubah `session()->flash('status', ...)` menjadi `session()->flash('error', ...)` dengan pesan sama: `Pengajuan berubah saat review disimpan. Muat ulang sebelum mengulang.`
  - Blok `status` lain tidak diubah.
- `resources/views/components/layouts/admin.blade.php`
  - Menambah blok kecil `@if (session('error'))` dengan gaya merah tepat setelah blok `status` hijau yang sudah ada. Blok lama tidak diubah.

### #16 — Lock gagal tanpa pesan
- `app/Livewire/Actions/Admin/Team.php`
  - `addMember()` dan `addDosen()` kini melakukan `session()->flash('error', 'Sedang diproses admin lain, coba lagi sebentar.')` saat `Cache::lock()->get()` gagal, lalu return.
  - Tetap memakai `get()` non-blocking (bukan `block()`); logika lain tidak diubah.

## Test
- File baru: `tests/Feature/FailureFlashTest.php` (2 test).
  - Stale `saveReview` harus menghasilkan flash `error`, bukan `status`.
  - Lock tidak didapat harus menghasilkan flash `error` dan tidak menambah dosen maupun audit log.
- Sebelum perbaikan: **2 failed**. Setelah perbaikan: **2 passed**.
- Catatan: Livewire menghapus flash data pada response tanpa redirect, sehingga test merekam flash lewat hook `Livewire\before('response')`. Ekspektasi tetap memeriksa kunci `error` vs `status`.

## Catatan file pemilik
- `resources/views/components/layouts/admin.blade.php` sudah memiliki perubahan lama pemilik sebelum perubahan ini: cache-buster CSS/JS, script sidebar collapse, tombol collapse, dan `<dialog id="dlg"></dialog>`. Perubahan di file ini hanya 5 baris blok error; bagian lama tidak diubah.
- Hunk lightbox di `resources/views/livewire/admin/submissions.blade.php` tidak disentuh.

## Verifikasi
- `php artisan test`: **134 passed (465 assertions)** — baseline 132 + 2 test baru.
- Tidak ada `git add`, `commit`, `stash`, `reset`, `checkout`, atau `restore`; tanpa Pint massal; tidak ada commit.

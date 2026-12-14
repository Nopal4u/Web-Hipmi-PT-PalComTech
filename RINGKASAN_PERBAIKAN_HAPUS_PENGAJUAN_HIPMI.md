# Ringkasan Perbaikan — Hapus Pengajuan Tidak Menyingkirkan Usaha

Tanggal: 28 Nov 2026  
Cabang: `fix/audit-hipmi-2026-11`  
Lingkup: permintaan pemilik project **di luar daftar audit**. Fase 1 dan Fase 2 tidak diubah, di-revert, atau dirapikan.

## Keputusan awal

Aksi hapus pengajuan **sudah ada**, jadi tidak ada fitur baru yang ditambahkan:

- `app/Livewire/Actions/Admin/Submissions.php` → `delete(int $id)`
- Alur: ambil pengajuan → kumpulkan `$submission->photos` → hapus baris pengajuan → `Media::delete($paths, Media::referencedBusinessPaths())`.

Karena aksi sudah ada, pekerjaan dilanjutkan ke pemeriksaan dampaknya pada data katalog dan file di storage.

## Bukti reproduksi

Test yang ditulis lebih dulu gagal sebelum perbaikan:

```
FAILED Tests\Feature\SubmissionDeleteTest > hapus pengajuan disetujui tidak menghapus usaha, foto, logo, atau tampilan publik
Failed asserting that false is true.
at tests\Feature\SubmissionDeleteTest.php:73 → Storage::disk('public')->exists($logo)

FAILED Tests\Feature\SubmissionDeleteTest > hapus pengajuan tidak menghapus file yang dipakai sebagai logo usaha
Failed asserting that false is true.
at tests\Feature\SubmissionDeleteTest.php:95 → Storage::disk('public')->exists($path)

Tests: 2 failed, 2 passed (15 assertions)
```

Yang **tidak** gagal: baris `Business` tetap ada, `is_active` tetap `true`, `business_id` pengajuan yang dihapus tidak lagi dipakai, dan brand tetap tampil di `/bisnis-umkm`. Yang rusak adalah **file fisik logo** di disk.

## Dampak nyata

`Media::referencedBusinessPaths()` mengumpulkan:

- `BusinessPhoto::query()->pluck('path')`
- semua `photos` dari `BusinessSubmission`

…tetapi **tidak memasukkan `businesses.logo`**. Karena `delete()` menghapus baris pengajuan **sebelum** memanggil `Media::delete()`, path yang sebelumnya hanya tercantum di pengajuan hilang dari daftar `keep`. Jika path itu juga dipakai `Business.logo`, file di storage ikut terhapus.

Hasil di produksi: baris `Business` masih menyimpan nilai `logo`, tetapi file tidak ada lagi → gambar rusak/404 di katalog publik. Foto `BusinessPhoto` sudah terlindungi karena masuk daftar `keep`.

## Perbaikan

Minimal, hanya di `app/Support/Media.php`:

```php
use App\Models\Business;
```

```php
$paths = array_merge(
    BusinessPhoto::query()->pluck('path')->all(),
    Business::query()->pluck('logo')->all()
);
```

Dengan ini semua pemanggil `Media::delete($paths, Media::referencedBusinessPaths())` — termasuk `delete()` pada pengajuan — otomatis menjaga file logo yang masih dipakai usaha.

Yang **tidak diubah**:

- `app/Livewire/Actions/Admin/Submissions.php` — `delete()` dan `reject()` tetap apa adanya.
- Perilaku `reject()` pada pengajuan disetujui tetap menghapus usaha (dibuktikan 4 test di `ApproveRaceTest.php`).
- Perubahan Fase 1 dan Fase 2.

## File diubah

| File | Perubahan |
|---|---|
| `app/Support/Media.php` | Tambah import `Business` dan masukkan `Business::query()->pluck('logo')` ke `referencedBusinessPaths()` |
| `tests/Feature/SubmissionDeleteTest.php` | File baru, 4 test |

## Test ditambah

1. **`hapus pengajuan disetujui tidak menghapus usaha, foto, logo, atau tampilan publik`** — approve, samakan logo dengan path foto pengajuan, hapus pengajuan; cek baris pengajuan hilang, `Business` tetap ada & `is_active` tidak berubah, foto/logo masih di DB dan di disk, brand tetap tampil di `/bisnis-umkm`.
2. **`hapus pengajuan tidak menghapus file yang dipakai sebagai logo usaha`** — pengajuan `menunggu` berbagi path dengan `Business.logo`; file harus tetap ada.
3. **`hapus pengajuan menunggu atau ditolak tetap membersihkan file yang tidak dipakai usaha`** — dataset `menunggu` dan `ditolak`; file yatim tetap dibersihkan seperti perilaku lama.

## Hasil test

```
php artisan test --filter='SubmissionDeleteTest|ApproveRaceTest|FileLifecycleTest|UploadedFileCleanupTest'
Tests: 19 passed (68 assertions)

php artisan test
Tests: 108 passed (351 assertions), 0 failed
```

104 test sebelum perubahan ini tetap hijau.

## Pesan commit

```
fix(submissions): lindungi logo usaha saat hapus pengajuan
```

## Catatan / hal yang diragukan

1. Tombol **Hapus** di `resources/views/livewire/admin/submissions.blade.php` saat ini hanya dirender untuk status `ditolak`. Untuk status `disetujui`, tombol yang muncul adalah **Tolak / Hapus** yang memanggil `reject()` dan menarik usaha dari katalog. Jadi secara UI admin belum bisa menjangkau `delete()` untuk pengajuan disetujui. Blade tidak diubah karena di luar file yang disebut; perlu keputusan terpisah jika tombolnya memang harus ditambahkan.
2. Perbaikan di `Media::referencedBusinessPaths()` bersifat umum, jadi juga melindungi logo saat pemanggil lain (`saveReview`, `reject`, dll.) menghapus file. Ini tidak mengubah `reject()` secara logis: setelah usaha dihapus dari DB, logo usaha tersebut tidak lagi masuk daftar `keep`, sehingga tetap dibersihkan.
3. Tidak ada `git add`, `git commit`, `git stash`, `git reset`, Pint massal, refaktor `Team.php`, atau perubahan file di luar `Media.php` dan test baru.

## Berhenti

Tidak lanjut ke Fase 3.

## File terkait

- `app/Livewire/Actions/Admin/Submissions.php` — aksi `delete()` (diperiksa, tidak diubah).
- `app/Support/Media.php` — perbaikan daftar path yang dilindungi.
- `tests/Feature/SubmissionDeleteTest.php` — test baru.
- `tests/Feature/ApproveRaceTest.php` — pembuktian perilaku `reject()` (tidak diubah pada perubahan ini).
- `RINGKASAN_PERBAIKAN_AUDIT_HIPMI_FASE2.md` — ringkasan Fase 2.

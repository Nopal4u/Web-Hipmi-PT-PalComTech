# Ringkasan Perbaikan Audit HIPMI PT PalComTech

Tanggal: 27 Nov 2026  
Cabang: `fix/audit-hipmi-2026-11` (HEAD `d4a84f6`)  
Lingkup yang dikerjakan: **Fase 0 + Fase 1 saja** — temuan **#3, #1, #2**. Fase 2 belum dimulai.

## Ringkasan eksekutif

- Audit ulang read-only sudah dilakukan dan ditulis ke `LAPORAN_AUDIT_ULANG_HIPMI.md` (20 temuan: 7 Must fix, 12 Should fix, 1 Nice to have).
- Tiga temuan paling mendesak sesuai verdict audit: **#1 reviewPhotos**, **#2 banner**, **#3 view paginasi Audit belum ter-track**.
- #1 dan #2 sudah diperbaiki dengan test Pest failing-first; #3 murni masalah git-tracking, jadi hanya diberi perintah `git add` untuk dijalankan pemilik repo.
- **Seluruh suite hijau: 87 passed (269 assertions), 0 failed** — 82 baseline + 5 test baru.
- Tidak ada `git add`, `git commit`, `git stash`, `git reset`, Pint massal, refaktor `Team.php`, atau perubahan pada ~60 file modifikasi milik owner.

---

## Hasil per temuan

### #3 — View paginasi Audit belum ikut ke git

| Item | Hasil |
|---|---|
| Status | **Selesai** (tanpa edit kode; menunggu `git add` dari Anda) |
| Konfirmasi masalah | `git status --short resources/views/vendor/pagination/ resources/views/livewire/admin/audit.blade.php` → `?? resources/views/vendor/pagination/`, ` M resources/views/livewire/admin/audit.blade.php`. Blade baris 70 memanggil `pagination::hipmi`, file view ada di working tree tapi belum ter-track. |
| Dampak jika diabaikan | Clone/CI/deploy bersih → `View [pagination::hipmi] not found` saat `/admin/audit` dirender dengan log > 1 halaman. |
| File yang perlu di-stage | `resources/views/vendor/pagination/hipmi.blade.php`, `resources/views/livewire/admin/audit.blade.php` |
| Test ditambah | Tidak ada. `AuditTrailTest` lolos di lokal karena file ada di working tree; tidak bisa disimulasikan gagal di checkout bersih tanpa operasi git. |
| Pesan commit | `fix(audit-#3): commit view paginasi hipmi untuk halaman Audit` |

Perintah yang harus Anda jalankan sendiri:

```bash
git add resources/views/vendor/pagination/hipmi.blade.php
git add resources/views/livewire/admin/audit.blade.php
```

### #1 — Admin bisa menghapus file arbitrari lewat `reviewPhotos`

| Item | Hasil |
|---|---|
| Status | **Selesai** |
| Konfirmasi masalah | `reviewPhotos` adalah public property Livewire; validasi `saveReview` hanya `['array','max:5']` tanpa aturan per elemen. |
| Bukti gagal lebih dulu | Test gagal: `Component has no errors` (validasi lolos) dan Flysystem melempar `PathTraversalDetected` saat path `..` dihapus. |
| Perbaikan | Tambah `use App\Support\Rules;` dan `'reviewPhotos.*' => Rules::relativePath()` beserta label error. |
| File diubah | `app/Livewire/Actions/Admin/Submissions.php`, `app/Support/Media.php`, `tests/Feature/PathTraversalProtectionTest.php` (baru) |
| Test ditambah | `reviewPhotos menolak path traversal "../../../.env"`, `Media::delete tidak menghapus file di luar disk public`, `Media::delete tetap menghapus file di dalam disk public` |
| Pesan commit | `fix(audit-#1): validasi path reviewPhotos dan pagar realpath di Media::delete` |

### #2 — Admin bisa menghapus file arbitrari lewat `banner` informasi

| Item | Hasil |
|---|---|
| Status | **Selesai** |
| Konfirmasi masalah | `banner` divalidasi hanya `['nullable','string','max:255']`; penghapusan memakai `Storage::disk('public')->delete()` dengan guard `http` saja. |
| Bukti gagal lebih dulu | Test gagal: validasi lolos dan `PathTraversalDetected` muncul saat banner berbahaya dihapus. |
| Perbaikan | `banner` pakai `Rules::relativePath()`; `$oldBanner` dan `delete()` dialihkan ke `Media::delete()`; import `Storage` dibuang karena tidak dipakai lagi. |
| File diubah | `app/Livewire/Actions/Admin/Info.php`, `app/Support/Media.php` (sama seperti #1), `tests/Feature/PathTraversalProtectionTest.php` |
| Test ditambah | `banner informasi menolak path traversal "../../../.env"`, `mengganti banner berbahaya tidak menghapus file di luar disk public` |
| Pesan commit | `fix(audit-#2): validasi banner informasi dan amankan penghapusan banner lama` |

---

## Ringkasan perubahan kode

**`app/Support/Media.php` — `delete()`**
- Ambil `$disk = Storage::disk('public')`, `$root = realpath($disk->path(''))`, normal separator Windows ke `/`.
- Untuk tiap path: lewati jika kosong / external / ada di `$keep` (perilaku lama dipertahankan).
- Hitung `$target = realpath($disk->path($path))`; tolak dengan `report("Path publik di luar storage ditolak: ...")` jika `realpath` gagal atau target bukan di bawah root disk.
- Baru panggil `$disk->delete($path)` untuk path yang aman.

**`app/Livewire/Actions/Admin/Submissions.php`**
- Import `App\Support\Rules`.
- `saveReview()`: `'reviewPhotos.*' => Rules::relativePath()` + custom attribute `foto pendukung`.

**`app/Livewire/Actions/Admin/Info.php`**
- `rules()`: `'banner' => Rules::relativePath()`.
- `save()`: `$oldBanner` dihapus via `Media::delete([$oldBanner])` bila berbeda dengan banner baru.
- `delete()`: `Media::delete([$banner])`.
- Hapus `use Illuminate\Support\Facades\Storage;`.

**`tests/Feature/PathTraversalProtectionTest.php` (baru, 5 test)**
- `Storage::fake('public')` + admin `super_admin` di `beforeEach`.
- Helper `pendingReviewSubmission()` untuk data pengajuan valid.
- File di luar disk dibuat lewat `$disk->path('../audit-nama.txt')`, dibersihkan di `finally` agar tidak menyentuh `.env` asli.

---

## Hasil test

**Sebelum perbaikan** — `php artisan test tests/Feature/PathTraversalProtectionTest.php`:

```
Tests: 4 failed, 1 passed (3 assertions)
```
- `reviewPhotos menolak path traversal` →gagal, component has no errors.
- `banner informasi menolak path traversal` → gagal, component has no errors.
- `Media::delete tidak menghapus file di luar disk public` → gagal, `PathTraversalDetected`.
- `mengganti banner berbahaya ...` → gagal, `PathTraversalDetected`.
- `Media::delete tetap menghapus file di dalam disk public` → lolos (kontrol positif).

**Sesudah perbaikan** — test baru:

```
Tests: 5 passed (12 assertions)
```

**Seluruh suite** — `php artisan test`:

```
Tests: 87 passed (269 assertions)
Duration: ~4.56s
```

Tidak ada test lama yang regresi; 82 test baseline tetap hijau.

---

## Catatan, perbedaan dengan laporan, dan keraguan

1. **Perbedaan penting:** dependencies yang terpasang sudah memiliki `WhitespacePathNormalizer` dari Flysystem yang melempar `PathTraversalDetected` untuk path mengandung `..`. Dengan demikian skenario "`.env` benar-benar terhapus" seperti di laporan **tidak reproduksi** di repo ini. Yang benar-benar terjadi: validasi lolos → path jahat tersimpan di DB → penghapusan memicu exception/500. Karena kode `Media::delete()` sendiri sesuai laporan dan pagar `realpath()` diminta eksplisit, perbaikan tetap dijalankan; sekarang path ditolak lebih awal di validasi dan di pagar tanpa exception.
2. `Rules::relativePath()` tidak menolak `https://...` (tidak ada `..`). Ini sudah konsisten dengan jalur impor yang ada. Penghapusan tetap aman karena `Media::isExternal()` melewati URL tersebut. Tidak diubah karena di luar lingkup temuan.
3. #3 tidak bisa dibuktikan gagal di CI/checkout bersih tanpa operasi git; status "selesai" berdasarkan konfirmasi `git status`, bukan simulasi deploy.
4. `LAPORAN_AUDIT_ULANG_HIPMI.md` (artefak sesi audit sebelumnya) masih uncommitted dan tidak disentuh saat perbaikan.
5. File `bootstrap/cache/services.php` dan `packages.php` masih menyebut provider Volt (file ignored, tidak ikut git) — temuan kecil di luar Fase 1, tidak dikerjakan.

---

## Yang belum dilakukan

Fase 2 dan seterusnya dari `PERBAIKAN_AUDIT_ULANG_HIPMI.md` belum dimulai, termasuk temuan #4–#20 seperti race approve/reject, duplikat `business_id` saat impor, `previous_status` hilang saat restore, `WithPagination` pada 4 daftar admin, dan sebagainya.

## File terkait

- `D:\PERBAIKAN_AUDIT_ULANG_HIPMI.md` — panduan fase perbaikan.
- `LAPORAN_AUDIT_ULANG_HIPMI.md` — sumber kebenaran 20 temuan audit.
- `RINGKASAN_PERBAIKAN_AUDIT_HIPMI.md` — ringkasan ini.
- `tests/Feature/PathTraversalProtectionTest.php` — test baru Fase 1.

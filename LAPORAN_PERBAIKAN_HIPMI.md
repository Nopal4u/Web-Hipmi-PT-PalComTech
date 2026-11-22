# Laporan Perbaikan Audit HIPMI

Branch: `fix/audit-hipmi-2026-11` · Basis: `9f24c4c` · **Tidak ada `git push`.**

## 1. Status per temuan

| # | Status | File utama yang diubah | Test regresi | Commit |
|---:|---|---|---|---|
| 1 | selesai | `Admin/Settings.php` | `ImportReferenceTest.php` | `79ff228` |
| 2 | selesai | `Admin/Settings.php`, `Admin/Info.php`, `Admin/Team.php`, `Support/Rules.php`, `Support/Media.php` | `ImportValidationTest.php` | `c29e193` |
| 3 | selesai | `Admin/Team.php` | `TeamValidationTest.php` | `79ff228` |
| 4 | selesai | `Admin/Submissions.php`, migrasi `000001` | `ApproveRaceTest.php` | `79ff228` |
| 5 | selesai | `Admin/Accounts.php` | `SuperAdminRaceTest.php`, `AdminAccessControlTest.php` | `d8d9ca1` |
| 6 | selesai | `database/seeders/HipmiSeeder.php` | `SeederIdempotencyTest.php` | `d8d9ca1` |
| 7 | selesai | `Support/Media.php`, komponen Team/Submissions/Businesses/Gallery | `FileLifecycleTest.php`, `UploadedFileCleanupTest.php` | `79ff228` |
| 8 | selesai | `Concerns/AuthorizesModule.php`, komponen modul admin | `ModuleAuthorizationTest.php`, `AdminAccessControlTest.php` | `d8d9ca1` |
| 9 | selesai | `app/Providers/AppServiceProvider.php` | `LivewireSessionTest.php` | `d8d9ca1` |
| 10 | selesai | `Admin/Team.php`, `Support/Rules.php` | `TeamPhotoUploadTest.php` | `c29e193` |
| 11 | **sebagian** | `.github/workflows/lint.yml` | — | `9c6a9e2` |
| 12 | selesai | `Support/TrustedProxy.php`, `config/trustedproxy.php`, `bootstrap/app.php`, `README.md` | `TrustedProxyTest.php` | `c29e193` |
| 13 | selesai | `Admin/Businesses.php`, `Models/Business.php`, `businesses.blade.php`, `Support/Rules.php` | `WhatsappValidationTest.php` | `c29e193`, `abb5188` |
| 14 | selesai | `Admin/Info.php`, `Models/Information.php`, migrasi `000002` | `InformationStatusToggleTest.php` | `a3393f0` |
| 15 | selesai | `Admin/Businesses.php`, `Admin/Gallery.php`, `Support/Rules.php` | `ColorValidationTest.php` | `c29e193` |
| 16 | selesai | `Admin/Team.php` (`modsEpoch++` setelah import) | tanpa test khusus (perubahan UI `wire:ignore`) | `79ff228` |
| 17 | **sebagian** | `Home.php`, `Gallery.php`, 4 list admin + blade-nya | `QueryLimitTest.php` | `03b0f94` |
| 18 | selesai | `Admin/Settings.php`, `README.md` | `BackupExportTest.php` | `4e9571b` |
| 19 | selesai | `package.json`, `package-lock.json` | diverifikasi dengan `npm run build` | `bcead99` |
| 20 | selesai (disesuaikan) | `composer.json`, `composer.lock` | diverifikasi dengan `composer validate` | `4e9571b` |
| 21 | selesai | `.env.example`, `README.md` | — | `4e9571b` |

Ringkasan commit:

- `c29e193` — Fase 1: validasi upload, impor, warna, trusted proxy (#10, #2, #15, #12)
- `79ff228` — Fase 2: integritas referensi, siklus file, validasi tim, kunci approve (#1, #7, #3, #4, #16)
- `d8d9ca1` — Fase 3: otorisasi tiap request, sesi Livewire, guard super admin, seeder idempoten (#8, #9, #5, #6)
- `abb5188`, `a3393f0`, `4e9571b`, `bcead99`, `9c6a9e2` — Fase 4 (#13, #14, #18/#21/#20, #19, #11)
- `03b0f94` — Fase 5: batas query Home dan paginasi admin (#17)

Test-first sesuai PRD: #4, #8, #9, #5, dan #6 direproduksi gagal lebih dulu lalu lolos setelah perbaikan. #17 juga direproduksi gagal lebih dulu (60 baris → 4, Collection → Paginator).

## 2. Hal yang tidak direproduksi / perlu verifikasi manual

- **Konkurensi (#4, #5):** test lokal berhasil mereproduksi kondisi basa dan membuktikan guard bekerja di SQLite. Uji beban/MySQL produksi tetap disarankan karena `lockForUpdate()` berperilaku berbeda di bawah transaksi nyata.
- **Invalidasi sesi (#9):** test mereproduksi penolakan update Livewire dari sesi lama (401). Perlu dicek manual dengan dua tab/browser setelah ganti sandi.
- **Snapshot basi (#8):** test mereproduksi 403 setelah role dicabut. Perlu dicek manual pada tab admin yang sudah terbuka.
- **Stored XSS (#10):** upload `.html`/`.svg`/`.php` ditolak di test. Perlu dipastikan tidak ada file lama berbahaya yang masih tersimpan di `storage/app/public/members`.
- **Trusted proxy (#12):** `config:cache` dan `route:cache` sukses lokal; test memastikan nilai dibaca dari `config()`. Perlu verifikasi manual header `X-Forwarded-For` dari load balancer di produksi.
- **`wire:ignore` setelah import (#16):** perbaikan sudah diterapkan, tetapi tampilan perlu dicek manual di browser.
- **#11:** gate `php artisan test` dan `npm run build` sudah aktif di CI. Gate `pint --test` **sengaja tidak diaktifkan** dan format massal dilewati sesuai keputusan owner. `vendor/bin/pint --test` lokal masih gagal di 49 file (termasuk file milik owner).
- **#17 bagian Team:** sengaja dilewati sesuai keputusan owner. `$people` masih diserialisasi penuh karena semua form pengurus diedit inline dan `team.blade.php` adalah file milik owner; refaktor akan mengubah UI.

## 3. Migrasi baru dan perintah deploy

| Migrasi | Tujuan | Catatan |
|---|---|---|
| `2026_11_22_000001_add_unique_business_id_to_submissions.php` | unique index `business_submissions.business_id` (#4) | Cek duplikat lebih dulu. Migration melempar `RuntimeException` bila ada duplikat; **tidak menghapus data**. Lokal: `dupes=0`. |
| `2026_11_22_000002_add_previous_status_to_information.php` | kolom nullable `information.previous_status` (#14) | Aman untuk data existing; rollback hanya menghapus kolom. |

Cek duplikat sebelum deploy:

```sql
SELECT business_id, COUNT(*) AS n
FROM business_submissions
WHERE business_id IS NOT NULL
GROUP BY business_id
HAVING COUNT(*) > 1;
```

Perintah deploy:

```bash
composer install --no-dev --optimize-autoloader
npm install && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan hipmi:reset-default-passwords   # hanya sekali pada database yang sudah ada
```

Kedua migrasi sudah dijalankan lokal dengan `php artisan migrate --force` dan sukses.

## 4. Keputusan yang butuh jawaban owner

Tidak ada keputusan terbuka. Tiga keputusan sudah dijawab selama pengerjaan:

1. **#20** — PRD meminta `^3.0`, tetapi versi terpasang/ter-lock adalah `v4.4.8`. Owner memilih **`^4.0`**; `composer.lock` hanya diperbarui hash-nya lewat `composer update --lock` (tanpa update dependency).
2. **#11** — owner memilih **tidak menjalankan format massal** dan tidak mengaktifkan gate `pint --test`. File milik owner tidak disentuh.
3. **#17 bagian Team** — owner memilih **melewati refaktor Team** dan mencatatnya sebagai sebagian.

## 5. Hasil akhir verifikasi

| Pemeriksaan | Hasil |
|---|---|
| `php artisan test` | **82 passed (257 assertions)** |
| `vendor/bin/pint --test` | **gagal, 49 file** — sesuai keputusan owner dilewati; gate CI tidak diaktifkan |
| `composer validate` | `./composer.json is valid` |
| `npm run build` | sukses (Vite 6.1.1) |
| `php artisan route:cache` | sukses, lalu `route:clear` |
| `php artisan config:cache` | sukses, lalu `config:clear` |
| `git push` | **tidak dilakukan** |

Perubahan owner (~60 file) tidak di-revert, di-format massal, atau ditimpa. Untuk `Home.php` dan `businesses.blade.php`, hanya hunk perbaikan yang di-stage ke commit; perubahan owner di file-file tersebut tetap ada di working tree.

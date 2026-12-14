# Diagnosis Flash Stale Review (#15) — Tanpa Perbaikan

## 1. Asal nilai pembanding di `saveReview()`

Dibaca dari DB **di awal method**, bukan disimpan saat form review dibuka.

`app/Livewire/Actions/Admin/Submissions.php`:

- `:161` — `$submission = BusinessSubmission::findOrFail($this->reviewingId);`
- `:163` — `$original = array_values($submission->photos ?? []);`
- `:164` — `$originalDescription = $submission->description;`
- `:165` — `$originalUpdatedAt = $submission->updated_at;`

Saat form dibuka, `review()` (`:114-125`) hanya menyimpan `reviewingId` (`:120`), `reviewDescription` (`:121`), `reviewPhotos` (`:122`), `newPhotos` (`:123`). Tidak ada snapshot lama yang disimpan.

Pengecekan stale terjadi di `:184-188` terhadap hasil `lockForUpdate()` (`:182`), dengan pagar update di `:191-197`. Jadi jendela deteksi hanya **antara pembacaan `:161-165` dan klaim update `:182/:191`** — milidetik dalam satu request. Form lama yang dibuka lebih awal **tidak terdeteksi**: saat Simpan ditekan, B membaca ulang DB yang sudah berisi tulisan A.

## 2. Skenario A menyimpan, lalu B (form lama) menyimpan

Dibuktikan dengan test sementara yang dijalankan lalu dihapus:

| Tahap | Nilai |
|---|---|
| Saat B buka form | `Deskripsi awal` |
| Setelah A simpan | `Tulisan A dari form baru` |
| Akhir di DB setelah B simpan | **`Tulisan B dari form lama`** |
| Flash saat response B | `status` = `Perubahan pengajuan disimpan.` |
| `session('error')` setelah response | `null` |
| `session('status')` setelah response | `null` |

Simpanan B **menimpa A tanpa pesan error**. B tidak masuk ke catch `:205-209`: `$originalDescription` dibaca ulang di `:164` setelah A menyimpan, sehingga kondisi `:184` cocok dan `update` di `:191` berhasil. B bahkan mendapat flash `status` (sukses).

## 3. Apakah flash tampil di layout pada response yang sama?

**Tidak.**

- Blok `resources/views/components/layouts/admin.blade.php:78-82` (`session('status')`) dan `:84-88` (`session('error')`) bagian dari layout HTML, dirender hanya saat **halaman dimuat penuh**.
- `saveReview()` hanya `session()->flash(...)` (`:218-225` / `:227`). Tidak ada `redirect()`, tidak ada `dispatch()`/event penampil pesan, dan `resources/views/livewire/admin/submissions.blade.php` tidak menampilkan `session('status')`/`session('error')` di dalam komponen.
- Response Livewire adalah payload JSON snapshot/efek komponen, bukan layout. `vendor/livewire/livewire/src/Mechanisms/HandleRequests/HandleRequests.php:240` memicu event `response`; `vendor/livewire/livewire/src/Features/SupportRedirects/SupportRedirects.php:20-25` **menghapus flash session** bila tidak ada redirect. Itu sebabnya `session('error')`/`session('status')` menjadi `null` setelah `call()`.

Konsekuensi uji manual dua tab: kotak merah tidak muncul karena (a) B tidak mendeteksi stale, dan (b) walau flash `error` terjadi, flash itu tetap dihapus Livewire sebelum layout dirender ulang.

**Caveat:** tidak dilakukan uji browser dua tab sungguhan; kesimpulan poin 3 berasal dari kode vendor Livewire dan test sementara, bukan observasi UI langsung.

## Catatan
- Test sementara `tests/Feature/DiagStaleFormTest.php` dibuat, dijalankan, lalu dihapus.
- Tidak ada kode aplikasi yang diubah, tidak ada operasi git mutating, tidak ada perbaikan yang diterapkan.

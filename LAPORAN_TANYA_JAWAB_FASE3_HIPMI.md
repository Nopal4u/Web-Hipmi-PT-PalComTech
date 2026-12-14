# Tanya Jawab Hasil Fase 3 — Audit HIPMI

Tidak ada kode aplikasi yang diubah. Saya hanya membaca kode dan menjalankan test yang sudah ada.

---

## 1. #15 — Request stale di `saveReview()`

**Jawaban:** Tidak tertimpa, tapi **gagalnya tidak jelas**: tidak ada error validasi, tidak ada exception ke UI, dan tidak ada log audit. Yang ada hanyalah `session()->flash('status', ...)` — tetapi di layout admin, `status` ditampilkan dengan gaya **hijau sukses**, sehingga pesan kegagalan ini mudah terlihat seperti notifikasi sukses.

Kode penanganan stale:

```php
// app/Livewire/Actions/Admin/Submissions.php:167-209
try {
    [$photos] = Media::transactionWithFiles(function (array &$newPaths) use (...) {
        ...
        $current = BusinessSubmission::whereKey($submission->id)
            ->lockForUpdate()->firstOrFail();

        if ($current->description !== $originalDescription
            || array_values($current->photos ?? []) !== $original
            || $current->updated_at->toDateTimeString() !== $originalUpdatedAt->toDateTimeString()) {
            throw new \RuntimeException('Pengajuan berubah saat review disimpan.');
        }

        $claimed = BusinessSubmission::whereKey($submission->id)
            ->where('updated_at', $originalUpdatedAt)
            ->where('description', $originalDescription)
            ->update([...]);

        if ($claimed !== 1) {
            throw new \RuntimeException('Pengajuan berubah saat review disimpan.');
        }

        return [$photos];
    });
} catch (\RuntimeException $e) {
    session()->flash('status', 'Pengajuan berubah saat review disimpan. Muat ulang sebelum mengulang.');

    return;
}
```

Efek sisi admin:

- `Media::transactionWithFiles()` sudah menghapus file baru milik request yang kalah (`Media.php:88-90`), jadi tidak ada file yatim dari request stale.
- `AuditLog::record()` di baris 213 **tidak jalan** karena sudah `return` lebih awal.
- `cancelReview()` di baris 230 **tidak jalan**, jadi panel/form review tetap terbuka dengan state lama.
- Flash `status` dirender di `resources/views/components/layouts/admin.blade.php:78-81` dengan warna hijau:

```blade
<div class="adm-bar" style="border-color:#A7F3D0;background:#ECFDF5;color:#047857;...">
  {{ session('status') }}
</div>
```

**Kesimpulan:** ada pesan, tapi bukan error; tampilannya menyerupai sukses. Bisa dikatakan “gagal diam-diam secara visual”.

---

## 2. #10 — File logo/foto setelah `reject()` pengajuan disetujui

**Jawaban:** **Tidak tertinggal**, selama path itu lokal dan tidak masih dipakai tabel lain. Itu sesuai desain `keep`.

Kode `reject()`:

```php
// app/Livewire/Actions/Admin/Submissions.php:72-87
$paths = DB::transaction(function () use ($submission) {
    $business = $submission->business_id
        ? Business::find($submission->business_id)
        : null;

    $paths = $business
        ? array_filter(array_merge([$business->logo], $business->photos->pluck('path')->all()))
        : [];

    $business?->delete();
    $submission->update(['status' => 'ditolak', 'business_id' => null]);

    return $paths;
});

Media::delete($paths, Media::referencedBusinessPaths());
```

`Media::delete()` melewati path yang masih ada di `$keep` (`Media.php:54`), dan `referencedBusinessPaths()` mengumpulkan foto usaha, logo usaha, serta foto pengajuan yang masih ada (`Media.php:96-107`).

Bukti test yang sudah ada:

```php
// tests/Feature/FileLifecycleTest.php:74-95
test('reject pengajuan membersihkan file usaha', function () {
    ...
    ->call('reject', $submission->id);

    expect(Storage::disk('public')->exists('businesses/logo.png'))->toBeFalse()
        ->and(Storage::disk('public')->exists('businesses/foto.png'))->toBeFalse()
        ->and(Storage::disk('public')->exists('submissions/foto.png'))->toBeTrue()
        ->and($submission->fresh()->status)->toBe('ditolak');
});
```

Hasil test:

```text
PASS Tests\Feature\FileLifecycleTest
✓ reject pengajuan membersihkan file usaha

Tests: 1 passed (4 assertions)
```

Penghapusan baris `Business` juga tercakup oleh test lain:

```text
PASS Tests\Feature\ApproveRaceTest
✓ reject pada pengajuan disetujui menyembunyikan usaha dari halaman publik

Tests: 1 passed (8 assertions)
```

Test itu menegaskan `business_id` jadi `null`, `Business` tidak lagi aktif/terlihat, dan halaman publik tidak menampilkan brand tersebut.

**Temuan:** tidak ada file tertinggal untuk skenario yang diuji. Foto pengajuan justru sengaja dipertahankan. Tidak ada perbaikan yang dilakukan.

---

## 3. #16 — `CACHE_STORE`, migrasi `cache_locks`, dan kegagalan lock

**Nilai `.env`:**

```text
.env:40:CACHE_STORE=database
```

**Migrasi ada:**

```php
// database/migrations/0001_01_01_000001_create_cache_table.php:20-24
Schema::create('cache_locks', function (Blueprint $table) {
    $table->string('key')->primary();
    $table->string('owner');
    $table->integer('expiration');
});
```

Konfigurasi database store:

```php
// config/cache.php:41-47
'database' => [
    'driver' => 'database',
    'table' => env('DB_CACHE_TABLE', 'cache'),
    'lock_table' => env('DB_CACHE_LOCK_TABLE'),
],
```

`DB_CACHE_LOCK_TABLE` tidak diset di `.env`, tetapi `DatabaseStore` Laravel memakai default `'cache_locks'` (`vendor/laravel/framework/src/Illuminate/Cache/DatabaseStore.php:93`), jadi tabel dari migrasi di atas yang dipakai.

Kode lock:

```php
// app/Livewire/Actions/Admin/Team.php:366-370
$lock = Cache::lock('team.add-member.'.$divisionId, 10);

if (! $lock->get()) {
    return;
}
```

```php
// app/Livewire/Actions/Admin/Team.php:396-400
$lock = Cache::lock('team.add-dosen', 10);

if (! $lock->get()) {
    return;
}
```

**Perilaku jika gagal dapat kunci:**

- Angka `10` adalah **masa berlaku lock** (detik), bukan waktu tunggu.
- `get()` adalah **non-blocking**: langsung mencoba `acquire()` sekali dan mengembalikan `bool` (`vendor/laravel/framework/src/Illuminate/Cache/Lock.php:89-101`).
- Jika gagal, `get()` mengembalikan `false`, lalu method **return lebih awal**.
- Hasilnya: **tidak ada dosen/anggota dibuat, tidak ada `AuditLog`, tidak ada `loadPeople()`, tidak ada `touch()`, tidak ada flash/status/error** untuk admin. Singkatnya: **no-op silent**.
- Tidak ada `LockTimeoutException` karena kode tidak memakai `block()`. `block()` baru menunggu dan melempar `LockTimeoutException` setelah habis waktunya (`Lock.php:113-124`).
- Jika holder crash sebelum `release()`, baris `cache_locks` kedaluwarsa setelah 10 detik dan bisa diambil request berikutnya.

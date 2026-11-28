<?php

namespace App\Support;

use App\Models\Business;
use App\Models\BusinessPhoto;
use App\Models\BusinessSubmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Media
{
    /**
     * Ubah path penyimpanan menjadi URL yang bisa dipakai browser.
     * Mendukung URL absolut, data URL, path publik Laravel, dan file storage.
     */
    public static function url(?string $path): string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return '';
        }

        if (preg_match('#^(https?:)?//#i', $path)
            || str_starts_with($path, '/')
            || str_starts_with($path, 'data:')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    /** Apakah nilai sudah berupa URL/path yang bisa langsung ditampilkan. */
    public static function isExternal(?string $path): bool
    {
        $path = trim((string) $path);

        return $path !== '' && (
            preg_match('#^(https?:)?//#i', $path)
            || str_starts_with($path, '/')
            || str_starts_with($path, 'data:')
        );
    }

    /** Hapus file lokal setelah DB sukses, kecuali path yang masih dipakai tabel lain. */
    public static function delete($paths, array $keep = []): void
    {
        $disk = Storage::disk('public');
        $root = realpath($disk->path(''));
        $rootNormalized = $root === false ? '' : rtrim(str_replace('\\', '/', $root), '/').'/';

        foreach (array_filter((array) $paths, 'is_string') as $path) {
            if ($path === '' || self::isExternal($path) || in_array($path, $keep, true)) {
                continue;
            }

            // File yang tidak ada tidak perlu dilaporkan; pagar hanya untuk file yang benar-benar ada.
            $target = $rootNormalized === '' ? false : realpath($disk->path($path));

            if ($target === false) {
                continue;
            }

            if (! str_starts_with(str_replace('\\', '/', $target), $rootNormalized)) {
                report("Path publik di luar storage ditolak: {$path}");
                continue;
            }

            if (! $disk->delete($path)) {
                report("Gagal menghapus file publik: {$path}");
            }
        }
    }

    /**
     * Jalankan penulisan DB dan kumpulkan path baru lewat $paths.
     * Jika transaksi gagal, file baru yang sudah tersimpan ikut dibersihkan.
     */
    public static function transactionWithFiles(callable $callback): mixed
    {
        $paths = [];

        try {
            return DB::transaction(function () use (&$paths, $callback) {
                return $callback($paths);
            });
        } catch (\Throwable $e) {
            self::delete($paths);

            throw $e;
        }
    }

    /** Path foto yang masih direferensikan pengajuan atau katalog usaha. */
    public static function referencedBusinessPaths(): array
    {
        $paths = array_merge(
            BusinessPhoto::query()->pluck('path')->all(),
            Business::query()->pluck('logo')->all()
        );

        foreach (BusinessSubmission::query()->pluck('photos') as $photos) {
            $paths = array_merge($paths, (array) $photos);
        }

        return array_values(array_unique(array_filter($paths, 'is_string')));
    }
}

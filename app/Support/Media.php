<?php

namespace App\Support;

use App\Models\Business;
use App\Models\BusinessPhoto;
use App\Models\BusinessSubmission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    /**
     * Simpan gambar unggahan ke disk publik.
     *
     * Jika ekstensi GD tersedia, gambar JPEG/PNG/WebP diperkecil agar sisi
     * terpanjang tidak melebihi $maxDimension, dikompresi, lalu disimpan
     * sebagai WebP. Tanpa GD, file asli tetap disimpan agar unggahan tidak gagal.
     */
    public static function storeImage(
        UploadedFile $file,
        string $directory,
        int $maxDimension = 1600,
        int $quality = 82
    ): string {
        $directory = trim($directory, '/');
        $optimized = self::optimizeImage($file, $maxDimension, $quality);

        if ($optimized !== null) {
            $path = ($directory === '' ? '' : $directory.'/').Str::random(40).'.webp';
            Storage::disk('public')->put($path, $optimized);

            return $path;
        }

        return $file->store($directory, 'public');
    }

    /** Ukuran asli gambar lokal di disk publik, atau null jika tidak tersedia/eksternal. */
    public static function dimensions(?string $path): ?array
    {
        $path = trim((string) $path);

        if ($path === '' || self::isExternal($path)) {
            return null;
        }

        try {
            $disk = Storage::disk('public');

            if (! $disk->exists($path)) {
                return null;
            }

            $info = @getimagesize($disk->path($path));
        } catch (\Throwable) {
            return null;
        }

        if (! $info || empty($info[0]) || empty($info[1])) {
            return null;
        }

        return [(int) $info[0], (int) $info[1]];
    }

    private static function optimizeImage(UploadedFile $file, int $maxDimension, int $quality): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            return null;
        }

        $mime = $file->getMimeType();
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        $realPath = $file->getRealPath();
        $bytes = $realPath ? @file_get_contents($realPath) : false;

        if ($bytes === false || $bytes === '') {
            return null;
        }

        $source = @imagecreatefromstring($bytes);
        if (! $source) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $maxDimension = max(1, $maxDimension);
        $scale = min(1, $maxDimension / max(1, $width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($newWidth, $newHeight);
        if (! $target) {
            imagedestroy($source);

            return null;
        }

        imagealphablending($target, false);
        imagesavealpha($target, true);
        $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
        imagefilledrectangle($target, 0, 0, $newWidth, $newHeight, $transparent);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        $encoded = @imagewebp($target, null, max(1, min(100, $quality)));
        $output = ob_get_clean();

        imagedestroy($source);
        imagedestroy($target);

        if (! $encoded || $output === false || $output === '') {
            return null;
        }

        return $output;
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

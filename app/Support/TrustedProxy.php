<?php

namespace App\Support;

final class TrustedProxy
{
    /**
     * Proxy tepercaya dari konfigurasi yang sudah di-cache.
     *
     * Saat kernel console di-resolve, repository config belum terdaftar. Pada
     * fase itu env() dipakai sebagai fallback agar bootstrap tidak fatal.
     */
    public static function configured(): array|string|null
    {
        $value = app()->bound('config')
            ? config('trustedproxy.proxies', '')
            : env('TRUSTED_PROXIES', '');

        return self::parse((string) $value);
    }

    public static function parse(string $value): array|string|null
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if ($value === '*') {
            return '*';
        }

        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }
}

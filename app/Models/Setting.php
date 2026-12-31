<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever('setting.'.$key, function () use ($key, $default) {
            return static::query()->where('key', $key)->value('value') ?? $default;
        });
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('setting.'.$key);
    }

    /**
     * Nomor WhatsApp resmi siap pakai untuk tautan wa.me.
     * Nomor kosong, terlalu pendek, atau placeholder (62 diikuti nol) diabaikan.
     */
    public static function whatsappNumber(): string
    {
        $digits = preg_replace('/\D/', '', (string) static::get('whatsapp', ''));

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        if (strlen($digits) < 10
            || strlen($digits) > 15
            || ! str_starts_with($digits, '62')
            || preg_match('/^62(?:0+)$/', $digits)) {
            return '';
        }

        return $digits;
    }

    public static function allKeyed(): array
    {
        return static::query()->pluck('value', 'key')->toArray();
    }
}

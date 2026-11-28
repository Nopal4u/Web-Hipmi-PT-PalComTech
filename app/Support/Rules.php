<?php

namespace App\Support;

use App\Models\Business;
use App\Models\BusinessSubmission;
use App\Models\Division;
use App\Models\GalleryAlbum;
use App\Models\Information;
use App\Models\Member;
use App\Models\Program;
use App\Models\Registration;
use Illuminate\Support\Facades\Validator;

/**
 * Aturan validasi bersama untuk input admin dan import cadangan.
 *
 * Batas panjang mengikuti lebar kolom di database/migrations, bukan nilai
 * yang kebetulan dipakai satu form.
 */
final class Rules
{
    public static function color(bool $required = false): array
    {
        return array_merge(
            [$required ? 'required' : 'nullable'],
            ['string', 'max:7', 'regex:/^#[0-9A-Fa-f]{6}$/']
        );
    }

    public static function photo(): array
    {
        return ['image', 'max:4096', 'mimes:jpg,jpeg,png,webp'];
    }

    public static function relativePath(): array
    {
        return ['nullable', 'string', 'max:255', 'regex:/^(?!\/)(?![A-Za-z]:)(?!.*\.\.)(?!.*\x00)[^\s\\\\]+$/'];
    }

    public static function externalUrl(): array
    {
        return [
            'nullable',
            'string',
            'max:255',
            function ($attribute, $value, $fail) {
                if ($value !== null && $value !== '' && Url::external((string) $value) === null) {
                    $fail("The {$attribute} field must be a valid http(s) URL.");
                }
            },
        ];
    }

    public static function whatsapp(): array
    {
        return ['required', 'string', 'max:20', 'regex:/^0?8\d{8,12}$/'];
    }

    public static function photoPaths(): array
    {
        return [
            'photos'      => ['array'],
            'photos.*.path' => self::relativePath(),
        ];
    }

    public static function memberRow(bool $requireId = false): array
    {
        return [
            'id'            => $requireId ? ['required', 'integer', 'min:1'] : ['nullable', 'integer', 'min:1'],
            'division_id'   => ['nullable', 'integer', 'min:1'],
            'group'         => ['nullable', 'in:'.implode(',', ['dosen', 'bph', 'division'])],
            'name'          => ['required', 'string', 'max:255'],
            'position'      => ['nullable', 'string', 'max:255'],
            'profile_type'  => ['nullable', 'in:mahasiswa,dosen'],
            'photo'         => self::relativePath(),
            'expertise'     => ['nullable', 'string', 'max:255'],
            'study_program' => ['nullable', 'string', 'max:255'],
            'year'          => ['nullable', 'string', 'max:8', function ($attribute, $value, $fail) {
                if ($value !== null && $value !== '' && ! preg_match('/^\d{4}$/', (string) $value)) {
                    $fail('Angkatan harus empat digit.');
                }
            }],
            'faculty'       => ['nullable', 'string', 'max:255'],
            'nidn'          => ['nullable', 'string', 'max:255'],
            'business'      => ['nullable', 'string', 'max:255'],
            'cv_url'        => self::externalUrl(),
            'portfolio_url' => self::externalUrl(),
            'linkedin'      => self::externalUrl(),
            'instagram'     => ['nullable', 'string', 'max:255'],
            'mods'          => ['array'],
            'mods.*'        => ['string', 'in:'.implode(',', array_keys(Member::MODULES))],
            'sort_order'    => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public static function divisionRow(): array
    {
        return [
            'id'          => ['required', 'integer', 'min:1'],
            'numeral'     => ['required', 'string', 'max:8'],
            'name'        => ['required', 'string', 'max:255'],
            'short_name'  => ['required', 'string', 'max:60'],
            'color'       => self::color(),
            'icon'        => ['nullable', 'string'],
            'focus'       => ['nullable', 'string'],
            'learning'    => ['nullable', 'string'],
            'leader_name' => ['nullable', 'string', 'max:255'],
            'sort_order'  => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public static function programRow(bool $requireId = false): array
    {
        return [
            'id'          => $requireId ? ['required', 'integer', 'min:1'] : ['nullable', 'integer', 'min:1'],
            'division_id' => ['required', 'integer', 'min:1'],
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'schedule'    => ['nullable', 'string', 'max:40'],
            'audience'    => ['nullable', 'string', 'max:255'],
            'status'      => ['nullable', 'in:'.implode(',', array_keys(Program::STATUSES))],
            'sort_order'  => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public static function informationRow(bool $requireId = false): array
    {
        return [
            'id'           => $requireId ? ['required', 'integer', 'min:1'] : ['nullable', 'integer', 'min:1'],
            'title'        => ['required', 'string', 'max:255'],
            'category'     => ['nullable', 'in:'.implode(',', array_keys(Information::CATEGORIES))],
            'date_label'   => ['nullable', 'string', 'max:80'],
            'status'       => ['nullable', 'in:'.implode(',', array_keys(Information::STATUSES))],
            'previous_status' => ['nullable', 'in:'.implode(',', array_keys(Information::STATUSES))],
            'summary'      => ['nullable', 'string', 'max:400'],
            'description'  => ['nullable', 'string'],
            'action_label' => ['nullable', 'string', 'max:40'],
            'action_url'   => self::externalUrl(),
            'banner'       => self::relativePath(),
            'is_pinned'    => ['nullable', 'boolean'],
            'is_hidden'    => ['nullable', 'boolean'],
        ];
    }

    public static function albumRow(bool $requireId = false): array
    {
        return array_merge([
            'id'          => $requireId ? ['required', 'integer', 'min:1'] : ['nullable', 'integer', 'min:1'],
            'title'       => ['required', 'string', 'max:255'],
            'date_label'  => ['nullable', 'string', 'max:40'],
            'category'    => ['nullable', 'in:'.implode(',', GalleryAlbum::CATEGORIES)],
            'color'       => self::color(),
            'description' => ['nullable', 'string'],
            'is_pinned'   => ['nullable', 'boolean'],
            'sort_order'  => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], self::photoPaths());
    }

    public static function businessRow(bool $requireId = false): array
    {
        return array_merge([
            'id'          => $requireId ? ['required', 'integer', 'min:1'] : ['nullable', 'integer', 'min:1'],
            'name'        => ['required', 'string', 'max:255'],
            'category'    => ['nullable', 'in:'.implode(',', array_keys(Business::CATEGORIES))],
            'color'       => self::color(),
            'founder'     => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'instagram'   => ['nullable', 'string', 'max:60'],
            'whatsapp'    => ['nullable', 'string', 'max:20'],
            'logo'        => self::relativePath(),
            'is_active'   => ['nullable', 'boolean'],
            'sort_order'  => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], self::photoPaths());
    }

    public static function submissionRow(bool $requireId = false): array
    {
        return [
            'id'            => $requireId ? ['required', 'integer', 'min:1'] : ['nullable', 'integer', 'min:1'],
            'brand'         => ['required', 'string', 'max:255'],
            'category'      => ['nullable', 'in:'.implode(',', array_keys(Business::CATEGORIES))],
            'description'   => ['nullable', 'string'],
            'founder'       => ['nullable', 'string', 'max:255'],
            'study_program' => ['nullable', 'string', 'max:60'],
            'year'          => ['nullable', 'string', 'max:8'],
            'nim'           => ['nullable', 'string', 'max:30'],
            'whatsapp'      => ['nullable', 'string', 'max:20'],
            'instagram'     => ['nullable', 'string', 'max:60'],
            'status'        => ['nullable', 'in:'.implode(',', array_keys(BusinessSubmission::STATUSES))],
            'business_id'   => ['nullable', 'integer', 'min:1'],
            'photos'        => ['array'],
            'photos.*'      => self::relativePath(),
        ];
    }

    public static function registrationRow(bool $requireId = false): array
    {
        return [
            'id'            => $requireId ? ['required', 'integer', 'min:1'] : ['nullable', 'integer', 'min:1'],
            'name'          => ['required', 'string', 'max:255'],
            'study_program' => ['nullable', 'string', 'max:255'],
            'whatsapp'      => ['required', 'string', 'max:20'],
            'motivation'    => ['nullable', 'string'],
            'status'        => ['nullable', 'in:'.implode(',', array_keys(Registration::STATUSES))],
        ];
    }

    /** Kembalikan pesan kesalahan pertama dari sekumpulan baris, atau null. */
    public static function firstRowError(array $rows, array $rules, string $label): ?string
    {
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                return "{$label} baris ".($index + 1).' bukan objek yang valid.';
            }

            $validator = Validator::make($row, $rules);

            if ($validator->fails()) {
                $field = array_key_first($validator->errors()->toArray());

                return "{$label} baris ".($index + 1)." ({$field}): ".$validator->errors()->first($field);
            }
        }

        return null;
    }

    /** Kumpulkan semua nilai division_id/business_id yang direferensikan payload. */
    public static function referencedIds(array $rows, string $field): array
    {
        return collect($rows)
            ->pluck($field)
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->map(fn ($value) => (int) $value)
            ->unique()
            ->values()
            ->all();
    }
}

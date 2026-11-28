<?php

use App\Livewire\Admin\Submissions;
use App\Models\BusinessSubmission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function reviewRaceSubmission(): BusinessSubmission
{
    return BusinessSubmission::create([
        'brand'         => 'Brand Race',
        'category'      => 'F&B',
        'description'   => 'Deskripsi awal',
        'founder'       => 'Pendiri',
        'study_program' => 'TI',
        'year'          => '2026',
        'nim'           => '123',
        'whatsapp'      => '08123456789',
        'status'        => 'menunggu',
        'photos'        => [],
    ]);
}

test('dua admin menyimpan review bersamaan tidak menimpa tulisan dan tidak menyisakan foto yatim', function () {
    Storage::fake('public');

    $admin = User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);
    $submission = reviewRaceSubmission();

    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==');

    $editor = fn (string $description) => Livewire::actingAs($admin)->test(Submissions::class)
        ->set('reviewingId', $submission->id)
        ->set('reviewDescription', $description)
        ->set('reviewPhotos', [])
        ->set('newPhotos', [UploadedFile::fake()->createWithContent('review.png', $png)]);

    $first = $editor('Tulisan admin pertama');
    $second = $editor('Tulisan admin kedua');

    // Jeda setelah A membaca baris, sebelum A menulis: request kedua menyimpan lebih dulu.
    $inListener = false;

    DB::listen(function ($query) use (&$inListener, $second) {
        if (! $inListener && str_contains($query->sql, 'from "business_submissions"')) {
            $inListener = true;

            try {
                $second->call('saveReview');
            } finally {
                $inListener = false;
            }
        }
    });

    $first->call('saveReview');

    $fresh = $submission->fresh();

    expect($fresh->description)->toBe('Tulisan admin kedua')
        ->and($fresh->photos)->toHaveCount(1);

    // Hanya file milik request yang menang yang boleh tersisa.
    expect(Storage::disk('public')->files('submissions'))->toBe($fresh->photos);
});

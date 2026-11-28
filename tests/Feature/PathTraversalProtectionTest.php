<?php

use App\Livewire\Admin\Info;
use App\Livewire\Admin\Submissions;
use App\Models\BusinessSubmission;
use App\Models\Information;
use App\Models\User;
use App\Support\Media;
use App\Support\Rules;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');

    $this->admin = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
});

function recordingExceptionHandler(): ExceptionHandler
{
    return new class implements ExceptionHandler
    {
        public array $reported = [];

        public function report(Throwable $e): void
        {
            $this->reported[] = $e->getMessage();
        }

        public function shouldReport(Throwable $e): bool
        {
            return true;
        }

        public function render($request, Throwable $e)
        {
            return new \Symfony\Component\HttpFoundation\Response('', 500);
        }

        public function renderForConsole($output, Throwable $e): void
        {
        }
    };
}

function pendingReviewSubmission(): BusinessSubmission
{
    return BusinessSubmission::create([
        'brand'         => 'Brand',
        'category'      => 'F&B',
        'description'   => 'Deskripsi',
        'founder'       => 'Pendiri',
        'study_program' => 'TI',
        'year'          => '2026',
        'nim'           => '123',
        'whatsapp'      => '08123456789',
        'status'        => 'menunggu',
        'photos'        => [],
    ]);
}

test('reviewPhotos menolak path traversal "../../../.env"', function () {
    $submission = pendingReviewSubmission();

    Livewire::actingAs($this->admin)->test(Submissions::class)
        ->set('reviewingId', $submission->id)
        ->set('reviewDescription', 'Deskripsi')
        ->set('reviewPhotos', ['../../../.env'])
        ->call('saveReview')
        ->assertHasErrors('reviewPhotos.0');

    expect($submission->fresh()->photos)->toBe([]);
});

test('banner informasi menolak path traversal "../../../.env"', function () {
    Livewire::actingAs($this->admin)->test(Info::class)
        ->set('title', 'Informasi')
        ->set('category', 'Pengumuman')
        ->set('status', 'buka')
        ->set('banner', '../../../.env')
        ->call('save')
        ->assertHasErrors('banner');

    expect(Information::where('banner', '../../../.env')->exists())->toBeFalse();
});

test('Media::delete tidak menghapus file di luar disk public', function () {
    $outside = Storage::disk('public')->path('../audit-outside.txt');
    file_put_contents($outside, 'rahasia');

    try {
        Media::delete('../audit-outside.txt');

        expect(file_exists($outside))->toBeTrue();
    } finally {
        if (file_exists($outside)) {
            unlink($outside);
        }
    }
});

test('Media::delete tetap menghapus file di dalam disk public', function () {
    Storage::disk('public')->put('submissions/foto.png', 'foto');

    Media::delete('submissions/foto.png');

    expect(Storage::disk('public')->exists('submissions/foto.png'))->toBeFalse();
});

test('mengganti banner berbahaya tidak menghapus file di luar disk public', function () {
    $outside = Storage::disk('public')->path('../audit-old-banner.txt');
    file_put_contents($outside, 'rahasia');

    $info = Information::create([
        'title'    => 'Informasi lama',
        'category' => 'Pengumuman',
        'status'   => 'buka',
        'banner'   => '../audit-old-banner.txt',
    ]);

    try {
        Livewire::actingAs($this->admin)->test(Info::class)
            ->call('edit', $info->id)
            ->set('title', 'Informasi baru')
            ->set('banner', 'banners/baru.png')
            ->call('save');

        expect(file_exists($outside))->toBeTrue()
            ->and($info->fresh()->banner)->toBe('banners/baru.png');
    } finally {
        if (file_exists($outside)) {
            unlink($outside);
        }
    }
});

test('Media::delete diam-diam melewati file yang tidak ada di disk', function () {
    $handler = recordingExceptionHandler();
    app()->instance(ExceptionHandler::class, $handler);

    Media::delete('submissions/tidak-ada.png');

    expect($handler->reported)->toBe([]);
});

test('Media::delete melaporkan file yang ada di luar root storage', function () {
    $outside = Storage::disk('public')->path('../audit-outside.txt');
    file_put_contents($outside, 'rahasia');

    $handler = recordingExceptionHandler();
    app()->instance(ExceptionHandler::class, $handler);

    try {
        Media::delete('../audit-outside.txt');

        expect($handler->reported)->toHaveCount(1)
            ->and($handler->reported[0])->toContain('Path publik di luar storage ditolak')
            ->and(file_exists($outside))->toBeTrue();
    } finally {
        if (file_exists($outside)) {
            unlink($outside);
        }
    }
});

test('Rules::relativePath menolak path berbahaya', function (string $path) {
    expect(Validator::make(['path' => $path], ['path' => Rules::relativePath()])->fails())->toBeTrue();
})->with([
    'path absolut'        => '/etc/passwd',
    'drive windows'       => 'C:\\x',
    'drive windows slash' => 'C:/x',
    'backslash traversal' => '..\\..\\x',
    'null byte'           => "gambar/\x00x.png",
]);

test('Rules::relativePath tetap mengizinkan path relatif dan URL https', function (string $path) {
    expect(Validator::make(['path' => $path], ['path' => Rules::relativePath()])->fails())->toBeFalse();
})->with([
    'path relatif' => 'submissions/foto.png',
    'https'        => 'https://example.com/gambar.png',
]);

<?php

use App\Livewire\Admin\Info;
use App\Livewire\Admin\Settings;
use App\Models\Information;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

function informationWithStatus(string $status): Information
{
    return Information::create([
        'title' => 'Informasi',
        'category' => 'Open Recruitment',
        'status' => $status,
    ]);
}

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);
});

test('status segera kembali ke segera setelah dibuka tutup', function () {
    $info = informationWithStatus('segera');

    Livewire::actingAs($this->admin)->test(Info::class)
        ->call('toggleStatus', $info->id)
        ->call('toggleStatus', $info->id);

    expect($info->fresh()->status)->toBe('segera')
        ->and($info->fresh()->previous_status)->toBeNull();
});

test('status buka kembali ke buka setelah dibuka tutup', function () {
    $info = informationWithStatus('buka');

    Livewire::actingAs($this->admin)->test(Info::class)
        ->call('toggleStatus', $info->id)
        ->call('toggleStatus', $info->id);

    expect($info->fresh()->status)->toBe('buka');
});

test('status tutup disimpan sebagai sebelumnya', function () {
    $info = informationWithStatus('segera');

    Livewire::actingAs($this->admin)->test(Info::class)
        ->call('toggleStatus', $info->id);

    expect($info->fresh()->status)->toBe('tutup')
        ->and($info->fresh()->previous_status)->toBe('segera');
});

test('ekspor lalu impor informasi mempertahankan previous_status saat toggle', function () {
    $this->actingAs($this->admin);

    $info = informationWithStatus('segera');

    Livewire::actingAs($this->admin)->test(Info::class)
        ->call('toggleStatus', $info->id);

    $response = (new Info)->export();

    ob_start();
    $response->sendContent();
    $json = ob_get_clean();

    $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

    expect($payload[0])->toHaveKey('previous_status')
        ->and($payload[0]['previous_status'])->toBe('segera');

    Information::query()->delete();

    Livewire::actingAs($this->admin)->test(Info::class)
        ->set('importFile', UploadedFile::fake()->createWithContent('informasi.json', $json))
        ->assertHasNoErrors();

    $restored = Information::firstOrFail();

    expect($restored->status)->toBe('tutup')
        ->and($restored->previous_status)->toBe('segera');

    Livewire::actingAs($this->admin)->test(Info::class)
        ->call('toggleStatus', $restored->id);

    expect($restored->fresh()->status)->toBe('segera');
});

test('cadangan pengaturan memulihkan previous_status informasi', function () {
    $this->actingAs($this->admin);

    $info = informationWithStatus('segera');

    Livewire::actingAs($this->admin)->test(Info::class)
        ->call('toggleStatus', $info->id);

    $response = (new Settings)->export();

    ob_start();
    $response->sendContent();
    $json = ob_get_clean();

    $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

    expect($payload['information'][0]['previous_status'])->toBe('segera');

    Information::query()->delete();

    Livewire::actingAs($this->admin)->test(Settings::class)
        ->set('backupFile', UploadedFile::fake()->createWithContent('backup.json', $json))
        ->assertHasNoErrors();

    $restored = Information::firstOrFail();

    expect($restored->previous_status)->toBe('segera');

    Livewire::actingAs($this->admin)->test(Info::class)
        ->call('toggleStatus', $restored->id);

    expect($restored->fresh()->status)->toBe('segera');
});

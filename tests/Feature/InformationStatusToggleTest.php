<?php

use App\Livewire\Admin\Info;
use App\Models\Information;
use App\Models\User;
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

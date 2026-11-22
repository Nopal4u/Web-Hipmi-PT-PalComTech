<?php

use App\Livewire\Admin\Settings;
use App\Models\User;

test('ekspor cadangan tidak memuat data akun', function () {
    $admin = User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);

    $this->actingAs($admin);

    $response = (new Settings)->export();

    ob_start();
    $response->sendContent();
    $json = ob_get_clean();

    $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

    expect($payload)->not->toHaveKey('users')
        ->and($json)->not->toContain('password');
});

<?php

use App\Models\AuditLog;
use App\Models\User;

test('logout admin dicatat di audit log', function () {
    $user = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);

    $this->actingAs($user)
        ->post(route('admin.logout'))
        ->assertRedirect(route('admin.login'));

    $this->assertGuest();

    expect(AuditLog::where('action', 'LOGOUT')
        ->where('module', 'AUTH')
        ->where('user_id', $user->id)
        ->exists())->toBeTrue();
});

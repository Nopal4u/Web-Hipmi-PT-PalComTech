<?php

use App\Livewire\Admin\Accounts;
use App\Models\User;
use Livewire\Livewire;

function superAdminPair(): array
{
    return [
        User::factory()->create(['role' => 'super_admin', 'is_active' => true, 'must_change_password' => false]),
        User::factory()->create(['role' => 'super_admin', 'is_active' => true, 'must_change_password' => false]),
    ];
}

test('menonaktifkan super admin tetap menyisakan satu akun aktif', function () {
    [$actor, $target] = superAdminPair();

    Livewire::actingAs($actor)->test(Accounts::class)
        ->call('toggleActive', $target->id);

    expect(User::where('role', 'super_admin')->where('is_active', true)->count())->toBeGreaterThanOrEqual(1)
        ->and(User::find($actor->id)?->is_active)->toBeTrue();
});

test('guard activeCount < 2 terpenuhi saat menghapus super admin dan actor tetap aktif', function () {
    $actor = User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);
    $target = User::factory()->create([
        'role' => 'super_admin', 'is_active' => false, 'must_change_password' => false,
    ]);

    expect(User::where('role', 'super_admin')->where('is_active', true)->count())->toBe(1);

    Livewire::actingAs($actor)->test(Accounts::class)
        ->call('delete', $target->id);

    expect(User::find($target->id))->not->toBeNull()
        ->and(User::find($actor->id)?->is_active)->toBeTrue()
        ->and(User::where('role', 'super_admin')->where('is_active', true)->count())->toBe(1);
});

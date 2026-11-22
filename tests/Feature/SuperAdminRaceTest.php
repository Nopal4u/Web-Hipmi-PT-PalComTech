<?php

use App\Livewire\Admin\Accounts;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function superAdminPair(): array
{
    return [
        User::factory()->create(['role' => 'super_admin', 'is_active' => true, 'must_change_password' => false]),
        User::factory()->create(['role' => 'super_admin', 'is_active' => true, 'must_change_password' => false]),
    ];
}

/** Simulasikan request lain yang mengubah status tepat setelah hitungan guard dibaca. */
function interleaveDeactivation(User $other, bool &$fired): void
{
    DB::listen(function (QueryExecuted $query) use ($other, &$fired) {
        if ($fired || ! str_contains(strtolower($query->sql), 'count')
            || ! in_array('super_admin', $query->bindings, true)) {
            return;
        }

        $fired = true;
        $other->update(['is_active' => false]);
    });
}

test('menonaktifkan super admin tetap menyisakan satu akun aktif', function () {
    [$actor, $target] = superAdminPair();
    $fired = false;
    interleaveDeactivation($actor, $fired);

    Livewire::actingAs($actor)->test(Accounts::class)
        ->call('toggleActive', $target->id);

    expect(User::where('role', 'super_admin')->where('is_active', true)->count())->toBeGreaterThanOrEqual(1);
});

test('menghapus super admin tetap menyisakan satu akun aktif', function () {
    [$actor, $target] = superAdminPair();
    $fired = false;
    interleaveDeactivation($actor, $fired);

    Livewire::actingAs($actor)->test(Accounts::class)
        ->call('delete', $target->id);

    expect(User::where('role', 'super_admin')->where('is_active', true)->count())->toBeGreaterThanOrEqual(1);
});

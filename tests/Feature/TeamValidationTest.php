<?php

use App\Livewire\Admin\Team;
use App\Models\Division;
use App\Models\Member;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'super_admin', 'is_active' => true, 'must_change_password' => false,
    ]);

    $this->division = Division::create([
        'numeral' => 'I', 'name' => 'Divisi', 'short_name' => 'Div',
    ]);

    $this->member = Member::create([
        'division_id' => $this->division->id, 'name' => 'Anggota',
    ]);
});

test('nama pengurus melebihi lebar kolom ditolak', function () {
    Livewire::actingAs($this->admin)->test(Team::class)
        ->set('people.'.$this->member->id.'.name', str_repeat('a', 400))
        ->assertHasErrors('people.'.$this->member->id.'.name');

    expect($this->member->fresh()->name)->toBe('Anggota');
});

test('angkatan harus empat digit', function () {
    Livewire::actingAs($this->admin)->test(Team::class)
        ->set('people.'.$this->member->id.'.year', '20245')
        ->assertHasErrors('people.'.$this->member->id.'.year');

    expect($this->member->fresh()->year)->toBeNull();
});

test('modul tak dikenal tidak disimpan', function () {
    Livewire::actingAs($this->admin)->test(Team::class)
        ->set('people.'.$this->member->id.'.mods', ['bogus', 'cv']);

    expect($this->member->fresh()->mods)->toBe(['cv']);
});

test('menambah anggota tidak membuat baris dengan nama kosong', function () {
    Livewire::actingAs($this->admin)->test(Team::class)
        ->call('addMember', $this->division->id);

    expect(Member::where('name', '')->count())->toBe(0)
        ->and(Member::where('division_id', $this->division->id)->count())->toBe(2);
});

test('mengosongkan nama tidak menimpa data tersimpan', function () {
    Livewire::actingAs($this->admin)->test(Team::class)
        ->set('people.'.$this->member->id.'.name', '');

    expect($this->member->fresh()->name)->toBe('Anggota');
});

<?php

use App\Livewire\Admin\Team;
use App\Models\Division;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');

    $this->admin = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);

    $division = Division::create([
        'numeral' => 'I', 'name' => 'Divisi', 'short_name' => 'Div',
    ]);

    $this->member = Member::create([
        'division_id' => $division->id,
        'group'       => 'division',
        'name'        => 'Anggota',
    ]);
});

test('foto pengurus harus berupa gambar', function () {
    Livewire::actingAs($this->admin)->test(Team::class)
        ->set('photoUploads.'.$this->member->id, UploadedFile::fake()->createWithContent(
            'evil.html',
            '<script>alert(1)</script>'
        ))
        ->assertHasErrors('photoUploads.'.$this->member->id);

    expect($this->member->fresh()->photo)->toBeNull()
        ->and(Storage::disk('public')->allFiles('members'))->toBe([]);
});

test('foto pengurus png valid tetap tersimpan', function () {
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==');

    Livewire::actingAs($this->admin)->test(Team::class)
        ->set('photoUploads.'.$this->member->id, UploadedFile::fake()->createWithContent('foto.png', $png))
        ->assertHasNoErrors();

    expect($this->member->fresh()->photo)->toStartWith('members/')
        ->and(Storage::disk('public')->allFiles('members'))->toHaveCount(1);
});

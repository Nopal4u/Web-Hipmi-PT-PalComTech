<?php

use App\Livewire\Admin\Businesses as AdminBusinesses;
use App\Livewire\Admin\Gallery as AdminGallery;
use App\Livewire\Admin\Info as AdminInfo;
use App\Models\Business;
use App\Models\BusinessPhoto;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\Information;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');

    $this->admin = User::factory()->create([
        'role'                 => 'super_admin',
        'is_active'            => true,
        'must_change_password' => false,
    ]);
});

test('menghapus usaha juga menghapus logo dan fotonya dari storage', function () {
    $business = Business::create(['name' => 'Usaha', 'logo' => 'businesses/logo.png']);
    $photo = BusinessPhoto::create(['business_id' => $business->id, 'path' => 'businesses/foto.png']);
    Storage::disk('public')->put($business->logo, 'logo');
    Storage::disk('public')->put($photo->path, 'foto');

    Livewire::actingAs($this->admin)->test(AdminBusinesses::class)
        ->call('delete', $business->id);

    expect(Business::count())->toBe(0)
        ->and(Storage::disk('public')->exists($business->logo))->toBeFalse()
        ->and(Storage::disk('public')->exists($photo->path))->toBeFalse();
});

test('menghapus satu foto usaha juga menghapus file fisiknya', function () {
    $business = Business::create(['name' => 'Usaha']);
    $photo = BusinessPhoto::create(['business_id' => $business->id, 'path' => 'businesses/foto.png']);
    Storage::disk('public')->put($photo->path, 'foto');

    Livewire::actingAs($this->admin)->test(AdminBusinesses::class)
        ->call('removePhoto', $photo->id);

    expect(BusinessPhoto::count())->toBe(0)
        ->and(Storage::disk('public')->exists($photo->path))->toBeFalse();
});

test('menghapus album galeri juga menghapus semua fotonya dari storage', function () {
    $album = GalleryAlbum::create(['title' => 'Album']);
    $photo = GalleryPhoto::create(['gallery_album_id' => $album->id, 'path' => 'gallery/foto.png']);
    Storage::disk('public')->put($photo->path, 'foto');

    Livewire::actingAs($this->admin)->test(AdminGallery::class)
        ->call('delete', $album->id);

    expect(GalleryAlbum::count())->toBe(0)
        ->and(Storage::disk('public')->exists($photo->path))->toBeFalse();
});

test('menghapus satu foto galeri juga menghapus file fisiknya', function () {
    $album = GalleryAlbum::create(['title' => 'Album']);
    $photo = GalleryPhoto::create(['gallery_album_id' => $album->id, 'path' => 'gallery/foto.png']);
    Storage::disk('public')->put($photo->path, 'foto');

    Livewire::actingAs($this->admin)->test(AdminGallery::class)
        ->call('removePhoto', $photo->id);

    expect(GalleryPhoto::count())->toBe(0)
        ->and(Storage::disk('public')->exists($photo->path))->toBeFalse();
});

test('menghapus informasi juga menghapus banner lokalnya', function () {
    $info = Information::create([
        'title' => 'Informasi', 'category' => 'Pengumuman', 'banner' => 'banners/banner.png',
    ]);
    Storage::disk('public')->put($info->banner, 'banner');

    Livewire::actingAs($this->admin)->test(AdminInfo::class)
        ->call('delete', $info->id);

    expect(Information::count())->toBe(0)
        ->and(Storage::disk('public')->exists($info->banner))->toBeFalse();
});

test('banner lama ikut dihapus setelah removeBanner disimpan', function () {
    $info = Information::create([
        'title' => 'Informasi', 'category' => 'Pengumuman', 'banner' => 'banners/banner.png',
    ]);
    Storage::disk('public')->put($info->banner, 'banner');

    Livewire::actingAs($this->admin)->test(AdminInfo::class)
        ->call('edit', $info->id)
        ->call('removeBanner')
        ->call('save');

    expect($info->fresh()->banner)->toBe('')
        ->and(Storage::disk('public')->exists($info->banner))->toBeFalse();
});

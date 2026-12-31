<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesModule;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessPhoto;
use App\Models\BusinessSubmission;
use App\Support\Media;
use App\Support\Rules;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Businesses extends Component
{
    use AuthorizesModule;

    use WithFileUploads;

    use WithPagination;

    public ?int $editingId = null;

    public string $name = '';
    public string $category = 'F&B';
    public string $color = '#10B981';
    public string $founder = '';
    public string $description = '';
    public string $instagram = '';
    public string $whatsapp = '';
    public bool $is_active = true;

    public $logo = null;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $photos = [];

    public string $search = '';
    public string $categoryFilter = 'semua';

    public bool $panelOpen = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->canAccess('businesses'), 403);
    }

    protected function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:100'],
            'category'      => ['required', 'in:'.implode(',', array_keys(Business::CATEGORIES))],
            'color'         => Rules::color(true),
            'founder'       => ['required', 'string', 'max:120'],
            'description'   => ['required', 'string', 'max:400'],
            'instagram'     => ['nullable', 'string', 'max:40'],
            'whatsapp'      => Rules::whatsapp(),
            'is_active'     => ['boolean'],
            'logo'          => ['nullable', 'image', 'max:2048'],
            'photos'        => ['array', 'max:5'],
            'photos.*'      => ['image', 'max:4096'],
        ];
    }

    public function save(): void
    {
        $this->authorizeModule('businesses');

        $digits = preg_replace('/\D/', '', $this->whatsapp);
        $this->whatsapp = str_starts_with($digits, '62') ? '0'.substr($digits, 2) : $digits;

        $data = $this->validate();
        $uploads = $this->photos;
        unset($data['photos'], $data['logo']);

        $data['instagram'] = ltrim((string) ($data['instagram'] ?? ''), '@');

        $editing = $this->editingId ? Business::findOrFail($this->editingId) : null;
        $oldLogo = $editing?->logo;

        $business = Media::transactionWithFiles(function (array &$newPaths) use ($data, $uploads, $editing) {
            if ($this->logo) {
                $data['logo'] = Media::storeImage($this->logo, 'businesses', 600);
                $newPaths[] = $data['logo'];
            }

            if ($editing) {
                $editing->update($data);
                $business = $editing;
            } else {
                $business = Business::create($data);
            }

            foreach ($uploads as $upload) {
                $path = Media::storeImage($upload, 'businesses');
                $newPaths[] = $path;
                BusinessPhoto::create([
                    'business_id' => $business->id,
                    'path'        => $path,
                    'sort_order'  => (int) BusinessPhoto::where('business_id', $business->id)->max('sort_order') + 1,
                ]);
            }

            return $business;
        });

        Media::delete([$oldLogo]);

        if ($editing) {
            AuditLog::record('UPDATE', 'UMKM', 'memperbarui usaha: '.$business->name);
            session()->flash('status', 'Usaha berhasil diperbarui.');
        } else {
            AuditLog::record('CREATE', 'UMKM', 'menambah usaha: '.$business->name);
            session()->flash('status', 'Usaha berhasil ditambahkan.');
        }

        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $this->authorizeModule('businesses');

        $business = Business::findOrFail($id);

        $this->panelOpen = true;
        $this->editingId = $business->id;
        $this->name = $business->name;
        $this->category = $business->category;
        $this->color = $business->color;
        $this->founder = $business->founder;
        $this->description = $business->description;
        $this->instagram = (string) $business->instagram;
        $this->whatsapp = (string) $business->whatsapp;
        $this->is_active = (bool) $business->is_active;
        $this->logo = null;
        $this->photos = [];
        $this->resetValidation();
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeModule('businesses');

        $business = Business::findOrFail($id);

        if (Business::whereKey($id)
            ->where('is_active', $business->is_active)
            ->update(['is_active' => ! $business->is_active]) !== 1) {
            return;
        }

        $business->refresh();
        AuditLog::record('UPDATE', 'UMKM', ($business->is_active ? 'mengaktifkan' : 'menonaktifkan').' usaha: '.$business->name);
        session()->flash('status', 'Status tampil usaha diperbarui.');
    }

    public function removePhoto(int $photoId): void
    {
        $this->authorizeModule('businesses');

        $photo = BusinessPhoto::findOrFail($photoId);
        $path = $photo->path;
        $photo->delete();
        Media::delete([$path], Media::referencedBusinessPaths());
        AuditLog::record('DELETE', 'UMKM', 'menghapus foto usaha #'.$photo->business_id);
        session()->flash('status', 'Foto dihapus.');
    }

    public function delete(int $id): void
    {
        $this->authorizeModule('businesses');

        $paths = DB::transaction(function () use ($id) {
            $business = Business::findOrFail($id);

            $paths = array_filter(array_merge(
                [$business->logo],
                $business->photos->pluck('path')->all()
            ));

            BusinessSubmission::where('business_id', $id)
                ->update(['status' => 'menunggu', 'business_id' => null]);

            $business->delete();

            AuditLog::record('DELETE', 'UMKM', 'menghapus usaha: '.$business->name);

            return $paths;
        });

        Media::delete($paths, Media::referencedBusinessPaths());

        session()->flash('status', 'Usaha dihapus.');

        if ($this->editingId === $id) {
            $this->resetForm();
        }
    }

    public function openPanel(): void
    {
        $this->resetForm();
        $this->panelOpen = true;
    }

    public function closePanel(): void
    {
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->reset([
            'editingId', 'name', 'founder', 'description', 'instagram',
            'whatsapp', 'logo', 'photos',
        ]);
        $this->panelOpen = false;
        $this->category = 'F&B';
        $this->color = '#10B981';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        $businesses = Business::with('photos')
            ->when($this->search !== '', fn ($query) => $query->where(function ($query) {
                $query->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('founder', 'like', '%'.$this->search.'%');
            }))
            ->when($this->categoryFilter !== 'semua', fn ($query) => $query->where('category', $this->categoryFilter))
            ->ordered()
            ->paginate(25);

        $editing = $this->editingId
            ? Business::with('photos')->find($this->editingId)
            : null;

        $previews = collect($this->photos)->map(function ($photo) {
            try {
                return $photo->temporaryUrl();
            } catch (\Throwable $e) {
                return null;
            }
        })->filter()->values()->all();

        $logoUrl = null;
        if ($this->logo) {
            try {
                $logoUrl = $this->logo->temporaryUrl();
            } catch (\Throwable $e) {
                $logoUrl = null;
            }
        } elseif ($editing?->logo) {
            $logoUrl = Media::url($editing->logo);
        }

        return view('livewire.admin.businesses', [
            'businesses' => $businesses,
            'editing'    => $editing,
            'total'      => Business::count(),
            'categories' => Business::CATEGORIES,
            'logoUrl'    => $logoUrl,
            'previews'   => $previews,
        ]);
    }
}

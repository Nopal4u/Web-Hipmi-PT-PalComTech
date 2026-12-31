<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessSubmission;
use App\Support\Media;
use App\Support\Seo;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Businesses extends Component
{
    use WithFileUploads;

    public string $search = '';
    public string $categoryFilter = 'all';

    public bool $submitted = false;

    public string $founder = '';
    public string $study_program = '';
    public string $year = '';
    public string $nim = '';
    public string $brand = '';
    public string $category = 'F&B';
    public string $description = '';
    public string $whatsapp = '';
    public string $instagram = '';

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $photos = [];

    public function updatedCategoryFilter($value): void
    {
        if ($value !== 'all' && ! array_key_exists((string) $value, Business::CATEGORIES)) {
            $this->categoryFilter = 'all';
        }
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->categoryFilter = 'all';
    }

    /** Validasi per langkah wizard (dipanggil dari Alpine sebelum pindah step). */
    public function validateStep(int $step): bool
    {
        $rules = match ($step) {
            1 => [
                'founder'       => ['required', 'string', 'max:120'],
                'study_program' => ['required', 'string', 'max:60'],
                'year'          => ['required', 'digits:4'],
                'nim'           => ['required', 'string', 'max:30'],
            ],
            2 => [
                'brand'       => ['required', 'string', 'max:100'],
                'category'    => ['required', 'in:'.implode(',', array_keys(Business::CATEGORIES))],
                'description' => ['required', 'string', 'max:400'],
            ],
            3 => [
                'whatsapp'  => ['required', 'string', 'regex:/^\+?[\d\s\-().]{8,20}$/'],
                'instagram' => ['nullable', 'string', 'max:40'],
                'photos'    => ['array', 'max:5'],
                'photos.*'  => ['image', 'max:4096'],
            ],
            default => [],
        };

        if ($rules === []) {
            return true;
        }

        try {
            $this->validate($rules, [], [
                'founder'       => 'nama founder',
                'study_program' => 'program studi',
                'year'          => 'angkatan',
                'brand'         => 'nama brand',
                'description'   => 'deskripsi usaha',
                'whatsapp'      => 'nomor WhatsApp',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Livewire hanya mengisi error bag lewat exception handler-nya.
            // Karena exception ditangkap di sini, isi bag secara manual agar @error tampil.
            $this->setErrorBag($e->validator->errors());

            return false;
        }

        return true;
    }

    public function submitBusiness(): void
    {
        if ($this->submitted) {
            return;
        }

        $key = 'business-submit:'.request()->ip();

        $data = $this->validate([
            'founder'       => ['required', 'string', 'max:120'],
            'study_program' => ['required', 'string', 'max:60'],
            'year'          => ['required', 'digits:4'],
            'nim'           => ['required', 'string', 'max:30'],
            'brand'         => ['required', 'string', 'max:100'],
            'category'      => ['required', 'in:'.implode(',', array_keys(Business::CATEGORIES))],
            'description'   => ['required', 'string', 'max:400'],
            'whatsapp'      => ['required', 'string', 'regex:/^\+?[\d\s\-().]{8,20}$/'],
            'instagram'     => ['nullable', 'string', 'max:40'],
            'photos'        => ['array', 'max:5'],
            'photos.*'      => ['image', 'max:4096'],
        ], [], [
            'founder'       => 'nama founder',
            'study_program' => 'program studi',
            'year'          => 'angkatan',
            'brand'         => 'nama brand',
            'description'   => 'deskripsi usaha',
            'whatsapp'      => 'nomor WhatsApp',
        ]);

        $digits = preg_replace('/\D/', '', $data['whatsapp']);

        if (strlen($digits) < 8) {
            $this->addError('whatsapp', 'Nomor WhatsApp tidak valid (minimal 8 digit angka).');

            return;
        }

        $this->whatsapp = $digits;

        // hit() mencatat jatah sebelum data ditulis dan hasilnya yang menentu.
        // Dua request paralel tidak bisa sama-sama lolos dari pemeriksaan.
        if (RateLimiter::hit($key, 300) > 3) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'brand' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $submission = Media::transactionWithFiles(function (array &$paths) use ($data, $digits) {
            foreach ($this->photos as $photo) {
                $paths[] = Media::storeImage($photo, 'submissions');
            }

            return BusinessSubmission::create([
                'brand'         => $data['brand'],
                'category'      => $data['category'],
                'description'   => $data['description'],
                'founder'       => $data['founder'],
                'study_program' => $data['study_program'],
                'year'          => $data['year'],
                'nim'           => $data['nim'],
                'whatsapp'      => $digits,
                'instagram'     => ltrim($data['instagram'] ?? '', '@'),
                'status'        => 'menunggu',
                'photos'        => $paths,
            ]);
        });

        AuditLog::record('CREATE', 'PENGAJUAN', 'pengajuan usaha baru: '.$submission->brand);

        $this->submitted = true;
    }

    public function resetSubmission(): void
    {
        $this->reset([
            'submitted', 'founder', 'study_program', 'year', 'nim',
            'brand', 'description', 'whatsapp', 'instagram', 'photos',
        ]);
        $this->category = 'F&B';
        $this->resetValidation();
    }

    public function removePhoto(int $index): void
    {
        unset($this->photos[$index]);
        $this->photos = array_values($this->photos);
    }

    public function render()
    {
        $search = mb_substr(trim($this->search), 0, 100);
        $categoryFilter = $this->categoryFilter;

        if ($categoryFilter !== 'all' && ! array_key_exists($categoryFilter, Business::CATEGORIES)) {
            $this->categoryFilter = 'all';
            $categoryFilter = 'all';
        }

        $matchingCategories = [];

        if ($search !== '') {
            $needle = mb_strtolower($search);

            foreach (Business::CATEGORIES as $key => $meta) {
                $haystack = mb_strtolower($key.' '.$meta['label'].' '.($meta['desc'] ?? ''));

                if (str_contains($haystack, $needle)) {
                    $matchingCategories[] = $key;
                }
            }
        }

        $businesses = Business::with('photos')->active()->ordered()
            ->when($categoryFilter !== 'all', fn ($query) => $query->where('category', $categoryFilter))
            ->when($search !== '', function ($query) use ($search, $matchingCategories) {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search));
                $like = '%'.$escaped.'%';

                $query->where(function ($sub) use ($like, $matchingCategories) {
                    $sub->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(founder) LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(category) LIKE ? ESCAPE '!'", [$like]);

                    if ($matchingCategories !== []) {
                        $sub->orWhereIn('category', $matchingCategories);
                    }
                });
            })
            ->limit((int) config('hipmi.public_list_limit', 200))->get();

        $payload = $businesses->map(fn (Business $business) => [
            'id'          => $business->id,
            'name'        => $business->name,
            'category'    => $business->category,
            'color'       => $business->color,
            'founder'     => $business->founder,
            'description' => $business->description,
            'instagram'   => $business->instagram,
            'instagram_url' => $business->instagram
                ? 'https://instagram.com/'.ltrim($business->instagram, '@')
                : '',
            'wa_link'     => $business->waLink(),
            'logo'        => Media::url($business->logo),
            'initial'     => $business->initial(),
            'photos'      => $business->photos->map(fn ($photo) => Media::url($photo->path))->values(),
        ])->values();

        return view('livewire.businesses', [
            'businesses'      => $businesses,
            'payload'         => $payload,
            'categories'      => Business::CATEGORIES,
            'hasActiveFilter' => $search !== '' || $categoryFilter !== 'all',
        ])->layoutData(['seo' => Seo::page('businesses')]);
    }
}

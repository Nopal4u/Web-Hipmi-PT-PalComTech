<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesModule;
use App\Models\AuditLog;
use App\Models\Information;
use App\Support\Media;
use App\Support\Rules;
use App\Support\Url;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Info extends Component
{
    use AuthorizesModule;

    use WithFileUploads;

    use WithPagination;

    public ?int $editingId = null;

    public string $title = '';
    public string $category = 'Open Recruitment';
    public string $date_label = '';
    public string $status = 'buka';
    public string $summary = '';
    public string $description = '';
    public string $action_label = 'Daftar Sekarang';
    public string $action_url = '';
    public string $banner = '';
    public bool $is_pinned = false;

    public $bannerFile = null;
    public $importFile = null;

    public string $statusFilter = 'semua';
    public string $savedAt = '';

    public bool $panelOpen = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->canAccess('info'), 403);
    }

    protected function rules(): array
    {
        return [
            'title'        => ['required', 'string', 'max:160'],
            'category'     => ['required', 'in:'.implode(',', array_keys(Information::CATEGORIES))],
            'date_label'   => ['nullable', 'string', 'max:80'],
            'status'       => ['required', 'in:'.implode(',', array_keys(Information::STATUSES))],
            'summary'      => ['nullable', 'string', 'max:150'],
            'description'  => ['nullable', 'string', 'max:5000'],
            'action_label' => ['nullable', 'string', 'max:40'],
            'action_url'   => ['nullable', 'string', 'max:255'],
            'banner'       => Rules::relativePath(),
            'bannerFile'   => ['nullable', 'image', 'max:4096'],
            'is_pinned'    => ['boolean'],
        ];
    }

    public function updated(string $name): void
    {
        if ($name === 'importFile') {
            $this->import();
        }
    }

    public function save(): void
    {
        $this->authorizeModule('info');

        $data = $this->validate();
        $data['action_url'] = Url::external($data['action_url'] ?? null) ?? '';
        unset($data['bannerFile']);

        $editing = $this->editingId ? Information::findOrFail($this->editingId) : null;
        $oldBanner = $editing?->banner;
        $newBanner = null;

        $info = Media::transactionWithFiles(function (array &$newPaths) use ($data, $editing, &$newBanner) {
            if ($this->bannerFile) {
                $data['banner'] = Media::storeImage($this->bannerFile, 'banners');
                $newPaths[] = $data['banner'];
            }

            $newBanner = $data['banner'] ?? null;

            if ($editing) {
                $editing->update($data);

                return $editing;
            }

            return Information::create($data);
        });

        if ($editing && $oldBanner && $oldBanner !== $newBanner) {
            Media::delete([$oldBanner], Information::where('banner', $oldBanner)->pluck('banner')->all());
        }

        AuditLog::record(
            $editing ? 'UPDATE' : 'CREATE',
            'PENGUMUMAN',
            ($editing ? 'memperbarui informasi: ' : 'menambah informasi: ').$info->title
        );
        session()->flash('status', $editing ? 'Informasi berhasil diperbarui.' : 'Informasi berhasil ditambahkan.');

        $this->touch();
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $this->authorizeModule('info');

        $info = Information::findOrFail($id);

        $this->panelOpen = true;
        $this->editingId = $info->id;
        $this->title = $info->title;
        $this->category = $info->category;
        $this->date_label = (string) $info->date_label;
        $this->status = $info->status;
        $this->summary = (string) $info->summary;
        $this->description = (string) $info->description;
        $this->action_label = (string) $info->action_label;
        $this->action_url = (string) $info->action_url;
        $this->banner = (string) $info->banner;
        $this->is_pinned = (bool) $info->is_pinned;
        $this->bannerFile = null;
        $this->resetValidation();
    }

    public function removeBanner(): void
    {
        $this->banner = '';
        $this->bannerFile = null;
    }

    public function delete(int $id): void
    {
        $this->authorizeModule('info');

        $info = Information::findOrFail($id);
        $banner = $info->banner;
        $info->delete();

        Media::delete([$banner], Information::where('banner', $banner)->pluck('banner')->all());

        AuditLog::record('DELETE', 'PENGUMUMAN', 'menghapus informasi: '.$info->title);
        session()->flash('status', 'Informasi dihapus.');

        if ($this->editingId === $id) {
            $this->resetForm();
        }
    }

    public function togglePinned(int $id): void
    {
        $this->authorizeModule('info');

        $info = Information::findOrFail($id);
        $info->update(['is_pinned' => ! $info->is_pinned]);

        AuditLog::record('UPDATE', 'PENGUMUMAN', ($info->is_pinned ? 'menyorot' : 'melepas sorotan').' informasi: '.$info->title);
        session()->flash('status', $info->is_pinned ? 'Informasi dijadikan sorotan utama.' : 'Sorotan informasi dilepas.');
    }

    public function toggleHidden(int $id): void
    {
        $this->authorizeModule('info');

        $info = Information::findOrFail($id);
        $info->update(['is_hidden' => ! $info->is_hidden]);

        AuditLog::record('UPDATE', 'PENGUMUMAN', ($info->is_hidden ? 'menyembunyikan' : 'menampilkan').' informasi: '.$info->title);
        session()->flash('status', $info->is_hidden ? 'Informasi disembunyikan dari web.' : 'Informasi kembali tampil di web.');
    }

    public function toggleStatus(int $id): void
    {
        $this->authorizeModule('info');

        $info = Information::findOrFail($id);
        $currentStatus = $info->status;

        if ($currentStatus === 'tutup') {
            $restore = $info->previous_status && isset(Information::STATUSES[$info->previous_status])
                ? $info->previous_status
                : 'buka';

            $attrs = ['status' => $restore, 'previous_status' => null];
        } else {
            $attrs = ['status' => 'tutup', 'previous_status' => $currentStatus];
        }

        // Update bersyarat: klik kedua dari state basi tidak boleh menimpa atau mencatat log lagi.
        if (Information::whereKey($id)->where('status', $currentStatus)->update($attrs) !== 1) {
            return;
        }

        $info->refresh();

        AuditLog::record('UPDATE', 'PENGUMUMAN', ($info->status === 'tutup' ? 'menutup' : 'mengaktifkan').' informasi: '.$info->title);
        session()->flash('status', $info->status === 'tutup' ? 'Informasi ditutup.' : 'Informasi diaktifkan kembali.');
    }

    public function export()
    {
        $this->authorizeModule('info');

        $items = Information::latest()->get()->map(fn (Information $info) => [
            'title'        => $info->title,
            'category'     => $info->category,
            'date_label'   => $info->date_label,
            'status'       => $info->status,
            'previous_status' => $info->previous_status,
            'summary'      => $info->summary,
            'description'  => $info->description,
            'action_label' => $info->action_label,
            'action_url'   => $info->action_url,
            'banner'       => $info->banner,
            'is_pinned'    => (bool) $info->is_pinned,
            'is_hidden'    => (bool) $info->is_hidden,
        ])->all();

        AuditLog::record('EXPORT', 'PENGUMUMAN', 'mengunduh cadangan informasi');

        $json = json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response()->streamDownload(
            fn () => print ($json),
            'informasi.json',
            ['Content-Type' => 'application/json']
        );
    }

    public function import(): void
    {
        $this->authorizeModule('info');

        if (! $this->importFile) {
            return;
        }

        $this->validate([
            'importFile' => ['required', 'file', 'max:10240'],
        ], [], ['importFile' => 'berkas informasi.json']);

        try {
            $payload = json_decode(
                (string) file_get_contents($this->importFile->getRealPath()),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\Throwable $e) {
            $this->addError('importFile', 'Berkas bukan JSON yang valid.');
            $this->reset('importFile');

            return;
        }

        if (! is_array($payload) || ! array_is_list($payload)) {
            $this->addError('importFile', 'Berkas harus berupa daftar informasi hasil ekspor.');
            $this->reset('importFile');

            return;
        }

        $rows = [];

        foreach ($payload as $index => $row) {
            if (! is_array($row)) {
                $this->addError('importFile', 'Informasi baris '.($index + 1).' bukan objek yang valid.');
                $this->reset('importFile');

                return;
            }

            $rows[] = [
                'title'        => trim((string) ($row['title'] ?? $row['judul'] ?? '')),
                'category'     => $row['category'] ?? $row['kategori'] ?? 'Pengumuman',
                'date_label'   => (string) ($row['date_label'] ?? $row['tanggal'] ?? ''),
                'status'       => $row['status'] ?? 'buka',
                'previous_status' => $row['previous_status'] ?? null,
                'summary'      => (string) ($row['summary'] ?? $row['ringkas'] ?? ''),
                'description'  => (string) ($row['description'] ?? $row['deskripsi'] ?? ''),
                'action_label' => (string) ($row['action_label'] ?? $row['labelAksi'] ?? 'Daftar Sekarang'),
                'action_url'   => (string) ($row['action_url'] ?? $row['linkAksi'] ?? ''),
                'banner'       => (string) ($row['banner'] ?? ''),
                'is_pinned'    => (bool) ($row['is_pinned'] ?? $row['pin'] ?? false),
                'is_hidden'    => (bool) ($row['is_hidden'] ?? $row['hide'] ?? false),
            ];
        }

        $error = Rules::firstRowError($rows, Rules::informationRow(), 'Informasi');

        if ($error !== null) {
            $this->addError('importFile', $error);
            $this->reset('importFile');

            return;
        }

        DB::transaction(function () use ($rows) {
            Information::query()->delete();

            foreach ($rows as $row) {
                $row['action_url'] = Url::external($row['action_url']) ?? '';

                Information::create($row);
            }
        });

        $this->resetForm();
        $this->reset('importFile');
        $this->touch();

        AuditLog::record('IMPORT', 'PENGUMUMAN', 'memulihkan informasi dari cadangan JSON');
        session()->flash('status', 'Informasi berhasil diimpor.');
    }

    public function reloadData(): void
    {
        $this->reset('importFile');
        session()->flash('status', 'Data informasi dimuat ulang dari server.');
    }

    protected function touch(): void
    {
        $this->savedAt = now()->format('H:i:s');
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
            'editingId', 'title', 'date_label', 'summary', 'description',
            'action_url', 'banner', 'bannerFile', 'is_pinned',
        ]);
        $this->panelOpen = false;
        $this->category = 'Open Recruitment';
        $this->status = 'buka';
        $this->action_label = 'Daftar Sekarang';
        $this->resetValidation();
    }

    public function render()
    {
        $items = Information::query()
            ->when($this->statusFilter === 'aktif', fn ($query) => $query->where('status', '!=', 'tutup'))
            ->when($this->statusFilter === 'tutup', fn ($query) => $query->where('status', 'tutup'))
            ->latest()
            ->paginate(25);

        return view('livewire.admin.info', [
            'items'      => $items,
            'total'      => Information::count(),
            'categories' => Information::CATEGORIES,
            'statuses'   => Information::STATUSES,
            'bannerUrl'  => $this->banner ? Media::url($this->banner) : null,
        ]);
    }
}

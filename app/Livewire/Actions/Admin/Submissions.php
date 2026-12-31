<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesModule;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessPhoto;
use App\Models\BusinessSubmission;
use App\Support\Media;
use App\Support\Rules;
use App\Support\XlsxExport;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Submissions extends Component
{
    use AuthorizesModule;

    use WithFileUploads;

    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'semua';

    public ?int $reviewingId = null;

    #[Locked]
    public ?string $reviewVersion = null;

    public string $reviewDescription = '';

    /** @var array<int, string> */
    public array $reviewPhotos = [];

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $newPhotos = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->canAccess('submissions'), 403);
    }

    public function approve(int $id): void
    {
        $this->authorizeModule('submissions');

        $submission = BusinessSubmission::findOrFail($id);

        if ($submission->status === 'disetujui' && $submission->business_id) {
            session()->flash('status', 'Pengajuan ini sudah disetujui sebelumnya.');

            return;
        }

        if (! $this->publishSubmission($submission)) {
            session()->flash('status', 'Pengajuan sudah diproses request lain atau ditolak.');

            return;
        }

        AuditLog::record('APPROVE', 'PENGAJUAN', 'menyetujui pengajuan usaha: '.$submission->brand);
        session()->flash('status', 'Pengajuan disetujui dan usaha sudah tampil di katalog.');
    }

    public function reject(int $id): void
    {
        $this->authorizeModule('submissions');

        $submission = BusinessSubmission::findOrFail($id);

        $paths = DB::transaction(function () use ($submission) {
            $business = $submission->business_id
                ? Business::find($submission->business_id)
                : null;

            $paths = $business
                ? array_filter(array_merge([$business->logo], $business->photos->pluck('path')->all()))
                : [];

            $business?->delete();
            $submission->update(['status' => 'ditolak', 'business_id' => null]);

            return $paths;
        });

        Media::delete($paths, Media::referencedBusinessPaths());

        if ($this->reviewingId === $submission->id) {
            $this->cancelReview();
        }

        AuditLog::record('REJECT', 'PENGAJUAN', 'menolak pengajuan usaha: '.$submission->brand);
        session()->flash('status', 'Pengajuan ditolak.');
    }

    public function delete(int $id): void
    {
        $this->authorizeModule('submissions');

        $submission = BusinessSubmission::findOrFail($id);
        $paths = $submission->photos ?? [];
        $submission->delete();
        Media::delete($paths, Media::referencedBusinessPaths());

        if ($this->reviewingId === $id) {
            $this->cancelReview();
        }

        AuditLog::record('DELETE', 'PENGAJUAN', 'menghapus pengajuan usaha: '.$submission->brand);
        session()->flash('status', 'Pengajuan dihapus.');
    }

    public function review(int $id): void
    {
        $this->authorizeModule('submissions');

        $submission = BusinessSubmission::findOrFail($id);

        $this->reviewingId = $submission->id;
        $this->reviewDescription = (string) $submission->description;
        $this->reviewPhotos = array_values($submission->photos ?? []);
        $this->newPhotos = [];
        $this->reviewVersion = (string) $submission->updated_at->toDateTimeString();
        $this->resetErrorBag();
    }

    public function cancelReview(): void
    {
        $this->reset(['reviewingId', 'reviewDescription', 'reviewPhotos', 'newPhotos']);
        $this->reviewVersion = null;
        $this->resetValidation();
    }

    public function removeReviewPhoto(int $index): void
    {
        unset($this->reviewPhotos[$index]);
        $this->reviewPhotos = array_values($this->reviewPhotos);
    }

    public function removeNewPhoto(int $index): void
    {
        unset($this->newPhotos[$index]);
        $this->newPhotos = array_values($this->newPhotos);
    }

    public function saveReview(bool $publish = false): void
    {
        $this->authorizeModule('submissions');

        $this->validate([
            'reviewDescription' => ['required', 'string', 'max:400'],
            'reviewPhotos'      => ['array', 'max:5'],
            'reviewPhotos.*'    => Rules::relativePath(),
            'newPhotos'         => ['array', 'max:5'],
            'newPhotos.*'       => ['image', 'max:4096'],
        ], [], [
            'reviewDescription' => 'deskripsi usaha',
            'reviewPhotos.*'    => 'foto pendukung',
            'newPhotos.*'       => 'foto pendukung',
        ]);

        $submission = BusinessSubmission::findOrFail($this->reviewingId);
        $wasApproved = $submission->status === 'disetujui';
        $original = array_values($submission->photos ?? []);
        $originalDescription = $submission->description;
        $originalUpdatedAt = $submission->updated_at;

        try {
            [$photos] = Media::transactionWithFiles(function (array &$newPaths) use ($submission, $original, $originalDescription, $originalUpdatedAt) {
                $photos = array_values($this->reviewPhotos);

                foreach ($this->newPhotos as $upload) {
                    if (count($photos) >= 5) {
                        break;
                    }

                    $path = Media::storeImage($upload, 'submissions');
                    $newPaths[] = $path;
                    $photos[] = $path;
                }

                $photos = array_slice($photos, 0, 5);
                $current = BusinessSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

                if ($this->reviewVersion !== null && $current->updated_at->toDateTimeString() !== $this->reviewVersion) {
                    throw new \RuntimeException('Pengajuan berubah saat review disimpan.');
                }

                if ($current->description !== $originalDescription
                    || array_values($current->photos ?? []) !== $original
                    || $current->updated_at->toDateTimeString() !== $originalUpdatedAt->toDateTimeString()) {
                    throw new \RuntimeException('Pengajuan berubah saat review disimpan.');
                }

                // Pagar utama: update hanya jika baris masih sama seperti saat dibaca.
                $claimed = BusinessSubmission::whereKey($submission->id)
                    ->where('updated_at', $originalUpdatedAt)
                    ->where('description', $originalDescription)
                    ->update([
                        'description' => trim($this->reviewDescription),
                        'photos'      => $photos,
                    ]);

                if ($claimed !== 1) {
                    throw new \RuntimeException('Pengajuan berubah saat review disimpan.');
                }

                return [$photos];
            });
        } catch (\RuntimeException $e) {
            $this->addError('review', 'Pengajuan ini sudah diubah admin lain. Tutup lalu buka ulang review sebelum menyimpan.');

            return;
        }

        Media::delete(array_diff($original, $photos), Media::referencedBusinessPaths());

        AuditLog::record('UPDATE', 'PENGAJUAN', 'memperbarui pengajuan usaha: '.$submission->brand);

        if ($publish || $wasApproved) {
            $published = $this->publishSubmission($submission, true);

            session()->flash(
                'status',
                ! $published
                    ? 'Perubahan pengajuan disimpan, tetapi katalog tidak diperbarui karena status pengajuan berubah.'
                    : ($wasApproved
                        ? 'Pengajuan diperbarui dan katalog UMKM ikut diperbarui.'
                        : 'Pengajuan disimpan dan dipublikasikan ke katalog.')
            );
        } else {
            session()->flash('status', 'Perubahan pengajuan disimpan.');
        }

        $this->cancelReview();
    }

    /**
     * Salin seluruh data pengajuan (termasuk foto) ke katalog UMKM publik.
     *
     * Klaim status terjadi di dalam transaksi, sebelum data katalog ditulis.
     * lockForUpdate() hanya efektif di MySQL; update bersyarat di bawah tetap
     * menjaga klaim tetap tunggal di SQLite.
     */
    protected function publishSubmission(BusinessSubmission $submission, bool $allowApproved = false): bool
    {
        $oldPaths = [];

        $published = Media::transactionWithFiles(function (array &$newPaths) use (&$oldPaths, $submission, $allowApproved) {
            // Baca ulang dengan kunci agar dua approve konkuren tidak membuat dua usaha.
            $current = BusinessSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if ($current->status === 'disetujui') {
                if (! $allowApproved || ! $current->business_id) {
                    return false;
                }
            } elseif (BusinessSubmission::whereKey($current->id)
                ->where('status', 'menunggu')
                ->update(['status' => 'disetujui']) !== 1) {
                // Status sudah diambil request lain (atau sudah ditolak).
                return false;
            }

            $meta = Business::CATEGORIES[$current->category] ?? null;

            $data = [
                'name'        => $current->brand,
                'category'    => $current->category,
                'color'       => $meta['color'] ?? '#2563EB',
                'founder'     => trim($current->founder.' · '.$current->study_program, ' ·'),
                'description' => $current->description,
                'instagram'   => $current->instagram,
                'whatsapp'    => preg_replace('/\D/', '', (string) $current->whatsapp),
                'is_active'   => true,
            ];

            $business = $current->business_id
                ? Business::whereKey($current->business_id)->lockForUpdate()->first()
                : null;

            if ($business) {
                $oldPaths = $business->photos->pluck('path')->all();
                $business->update($data);
                BusinessPhoto::where('business_id', $business->id)->delete();
            } else {
                $data['sort_order'] = (int) Business::max('sort_order') + 1;
                $business = Business::create($data);
            }

            foreach (array_values($current->photos ?? []) as $index => $path) {
                BusinessPhoto::create([
                    'business_id' => $business->id,
                    'path'        => $path,
                    'sort_order'  => $index + 1,
                ]);
            }

            // Tautkan hanya jika status masih milik transaksi ini. Di SQLite
            // (tanpa row lock) reject yang menyela akan membatalkan penulisan.
            if (BusinessSubmission::whereKey($current->id)
                ->where('status', 'disetujui')
                ->update(['business_id' => $business->id]) !== 1) {
                throw new \RuntimeException('Status pengajuan berubah saat dipublikasikan.');
            }

            return true;
        });

        if ($published) {
            Media::delete($oldPaths, Media::referencedBusinessPaths());
        }

        return $published;
    }

    public function export()
    {
        $this->authorizeModule('submissions');

        AuditLog::record('EXPORT', 'PENGAJUAN', 'mengunduh data pengajuan sebagai Excel');

        $rows = $this->filteredQuery()
            ->latest()
            ->get()
            ->values()
            ->map(fn (BusinessSubmission $submission, int $index) => [
                $index + 1,
                XlsxExport::localDateTime($submission->created_at),
                $submission->brand,
                $submission->category,
                $submission->description,
                $submission->founder,
                $submission->nim,
                $submission->study_program,
                $submission->year,
                $submission->whatsapp,
                $submission->instagram,
                $submission->statusLabel(),
                count($submission->photos ?? []),
            ]);

        return XlsxExport::download(
            'pengajuan-umkm-hipmi-'.now()->format('Ymd_His').'.xlsx',
            'Pengajuan UMKM',
            [
                ['label' => 'No', 'width' => 5],
                ['label' => 'Tanggal (WIB)', 'width' => 22],
                ['label' => 'Nama Brand', 'width' => 26],
                ['label' => 'Kategori', 'width' => 20],
                ['label' => 'Deskripsi', 'width' => 46, 'wrap' => true],
                ['label' => 'Founder', 'width' => 24],
                ['label' => 'NIM', 'width' => 14, 'text' => true],
                ['label' => 'Program Studi', 'width' => 26, 'wrap' => true],
                ['label' => 'Angkatan', 'width' => 10, 'text' => true],
                ['label' => 'WhatsApp', 'width' => 16, 'text' => true],
                ['label' => 'Instagram', 'width' => 20],
                ['label' => 'Status Kurasi', 'width' => 20],
                ['label' => 'Jumlah Foto', 'width' => 12],
            ],
            $rows
        );
    }

    protected function filteredQuery()
    {
        return BusinessSubmission::query()
            ->when($this->search !== '', fn ($query) => $query->where(function ($query) {
                $query->where('brand', 'like', '%'.$this->search.'%')
                    ->orWhere('founder', 'like', '%'.$this->search.'%');
            }))
            ->when($this->statusFilter !== 'semua', fn ($query) => $query->where('status', $this->statusFilter));
    }

    public function render()
    {
        $submissions = $this->filteredQuery()->latest()->paginate(25);

        $reviewing = $this->reviewingId
            ? BusinessSubmission::find($this->reviewingId)
            : null;

        $newPhotoPreviews = collect($this->newPhotos)->map(function ($photo) {
            try {
                return $photo->temporaryUrl();
            } catch (\Throwable $e) {
                return null;
            }
        })->filter()->values()->all();

        return view('livewire.admin.submissions', [
            'submissions'      => $submissions,
            'statuses'         => BusinessSubmission::STATUSES,
            'reviewing'        => $reviewing,
            'newPhotoPreviews' => $newPhotoPreviews,
        ]);
    }
}

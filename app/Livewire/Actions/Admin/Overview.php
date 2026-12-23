<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessSubmission;
use App\Models\GalleryAlbum;
use App\Models\Information;
use App\Models\Program;
use App\Models\Registration;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Overview extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->canAccess('overview'), 403);
    }

    public function render()
    {
        $statusCounts = fn (string $model): array => $model::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();

        $submissionCounts = $statusCounts(BusinessSubmission::class);
        $registrationCounts = $statusCounts(Registration::class);
        $programCounts = $statusCounts(Program::class);

        $user = auth()->user();
        $canSubmissions = (bool) $user?->canAccess('submissions');
        $canRegistrations = (bool) $user?->canAccess('registrations');
        $canAudit = (bool) $user?->canAccess('audit');
        $canPrograms = (bool) $user?->canAccess('programs');

        $activeBusinesses = Business::where('is_active', true)->count();
        $totalBusinesses = Business::count();
        $pendingSubmissionsCount = $submissionCounts['menunggu'] ?? 0;
        $totalSubmissions = BusinessSubmission::count();
        $totalAlbums = GalleryAlbum::count();
        $runningPrograms = $programCounts['berjalan'] ?? 0;
        $totalPrograms = Program::count();
        $activeInfo = Information::where('status', '!=', 'tutup')->count();
        $totalInfo = Information::count();
        $newRegistrationsCount = $registrationCounts['baru'] ?? 0;
        $totalRegistrations = Registration::count();

        $statusSeries = function (string $model, array $keys, array $counts): array {
            $series = ['labels' => [], 'values' => [], 'colors' => []];

            foreach ($keys as $key) {
                $meta = $model::STATUSES[$key] ?? ['label' => $key, 'color' => '#64748B'];
                $series['labels'][] = $meta['label'];
                $series['values'][] = $counts[$key] ?? 0;
                $series['colors'][] = $meta['color'];
            }

            return $series;
        };

        $chartData = [
            'overview' => [
                ['label' => 'Bisnis UMKM', 'total' => $totalBusinesses, 'note' => $activeBusinesses.' aktif'],
                ['label' => 'Pengajuan', 'total' => $totalSubmissions, 'note' => $pendingSubmissionsCount.' menunggu'],
                ['label' => 'Galeri', 'total' => $totalAlbums, 'note' => 'album dokumentasi'],
                ['label' => 'Proker', 'total' => $totalPrograms, 'note' => $runningPrograms.' berjalan'],
                ['label' => 'Informasi', 'total' => $totalInfo, 'note' => $activeInfo.' aktif'],
                ['label' => 'Pendaftar', 'total' => $totalRegistrations, 'note' => $newRegistrationsCount.' baru'],
            ],
            'statuses' => [
                'submissions' => ['title' => 'Pengajuan UMKM'] + $statusSeries(BusinessSubmission::class, ['menunggu', 'disetujui', 'ditolak'], $submissionCounts),
                'registrations' => ['title' => 'Pendaftaran Anggota'] + $statusSeries(Registration::class, ['baru', 'dihubungi', 'diterima', 'ditolak'], $registrationCounts),
                'programs' => ['title' => 'Program Kerja'] + $statusSeries(Program::class, ['berjalan', 'selesai', 'mendatang'], $programCounts),
            ],
        ];

        $pendingSubmissionQueue = $canSubmissions
            ? BusinessSubmission::query()
                ->where('status', 'menunggu')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
            : collect();

        $newRegistrationQueue = $canRegistrations
            ? Registration::query()
                ->where('status', 'baru')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
            : collect();

        $recentLogs = $canAudit
            ? AuditLog::query()
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(6)
                ->get()
            : collect();

        $activePrograms = (! $canAudit && $canPrograms)
            ? Program::with('division')
                ->whereIn('status', ['berjalan', 'mendatang'])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->limit(5)
                ->get()
            : collect();

        return view('livewire.admin.overview', compact(
            'chartData',
            'canSubmissions',
            'canRegistrations',
            'canAudit',
            'canPrograms',
            'pendingSubmissionQueue',
            'pendingSubmissionsCount',
            'newRegistrationQueue',
            'newRegistrationsCount',
            'recentLogs',
            'activePrograms',
        ));
    }
}

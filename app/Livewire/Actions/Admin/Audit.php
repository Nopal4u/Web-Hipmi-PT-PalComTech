<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesModule;
use App\Models\AuditLog;
use App\Support\XlsxExport;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Audit extends Component
{
    use AuthorizesModule;
    use WithPagination;

    public string $search = '';
    public string $actionFilter = 'semua';
    public string $moduleFilter = 'semua';

    public function mount(): void
    {
        abort_unless(auth()->user()?->canAccess('audit'), 403);
    }

    public function export()
    {
        $this->authorizeModule('audit');

        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $rows = $this->filteredQuery()
            ->latest()
            ->limit(5000)
            ->get()
            ->values()
            ->map(fn (AuditLog $log, int $index) => [
                $index + 1,
                XlsxExport::localDateTime($log->created_at),
                $log->actor,
                $log->action,
                $log->module,
                $log->description,
            ]);

        return XlsxExport::download(
            'audit-log-hipmi-'.now()->format('Ymd_His').'.xlsx',
            'Audit Log',
            [
                ['label' => 'No', 'width' => 5],
                ['label' => 'Waktu (WIB)', 'width' => 24],
                ['label' => 'Aktor', 'width' => 22],
                ['label' => 'Aksi', 'width' => 14],
                ['label' => 'Modul', 'width' => 18],
                ['label' => 'Keterangan', 'width' => 60, 'wrap' => true],
            ],
            $rows
        );
    }

    protected function filteredQuery()
    {
        return AuditLog::query()
            ->when($this->search !== '', fn ($query) => $query->where(function ($query) {
                $query->where('description', 'like', '%'.$this->search.'%')
                    ->orWhere('actor', 'like', '%'.$this->search.'%');
            }))
            ->when($this->actionFilter !== 'semua', fn ($query) => $query->where('action', $this->actionFilter))
            ->when($this->moduleFilter !== 'semua', fn ($query) => $query->where('module', $this->moduleFilter));
    }

    public function render()
    {
        $logs = $this->filteredQuery()
            ->latest()
            ->paginate(50);

        return view('livewire.admin.audit', [
            'logs'     => $logs,
            'actions'  => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'modules'  => AuditLog::query()->distinct()->orderBy('module')->pluck('module'),
        ]);
    }
}

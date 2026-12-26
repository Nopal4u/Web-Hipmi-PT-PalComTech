<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesModule;
use App\Models\AuditLog;
use App\Models\Registration;
use App\Support\XlsxExport;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Registrations extends Component
{
    use AuthorizesModule;

    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'semua';

    public function mount(): void
    {
        abort_unless(auth()->user()?->canAccess('registrations'), 403);
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->authorizeModule('registrations');

        abort_unless(array_key_exists($status, Registration::STATUSES), 422);

        $registration = Registration::findOrFail($id);

        if (Registration::whereKey($id)
            ->where('status', $registration->status)
            ->where('status', '!=', $status)
            ->update(['status' => $status]) !== 1) {
            return;
        }

        $registration->refresh();

        AuditLog::record('UPDATE', 'PENDAFTARAN', 'mengubah status pendaftar '.$registration->name.' → '.$registration->statusLabel());
        session()->flash('status', 'Status pendaftar diperbarui.');
    }

    public function delete(int $id): void
    {
        $this->authorizeModule('registrations');

        $registration = Registration::findOrFail($id);
        $registration->delete();
        AuditLog::record('DELETE', 'PENDAFTARAN', 'menghapus pendaftar: '.$registration->name);
        session()->flash('status', 'Data pendaftar dihapus.');
    }

    /**
     * Tandai pendaftar baru sebagai "Dihubungi" saat admin membuka chat WhatsApp.
     */
    public function markContacted(int $id): void
    {
        $this->authorizeModule('registrations');

        $registration = Registration::find($id);

        if (! $registration || $registration->status !== 'baru') {
            return;
        }

        $registration->update(['status' => 'dihubungi']);
        AuditLog::record('UPDATE', 'PENDAFTARAN', 'menghubungi pendaftar '.$registration->name.' via WhatsApp');
        session()->flash('status', 'Pendaftar ditandai sebagai Dihubungi.');
    }

    public function export()
    {
        $this->authorizeModule('registrations');

        AuditLog::record('EXPORT', 'PENDAFTARAN', 'mengunduh data pendaftar sebagai Excel');

        $rows = $this->filteredQuery()
            ->latest()
            ->get()
            ->values()
            ->map(fn (Registration $registration, int $index) => [
                $index + 1,
                XlsxExport::localDateTime($registration->created_at),
                $registration->name,
                $registration->study_program,
                $registration->whatsapp,
                $registration->motivation,
                $registration->statusLabel(),
            ]);

        return XlsxExport::download(
            'pendaftar-hipmi-'.now()->format('Ymd_His').'.xlsx',
            'Pendaftar',
            [
                ['label' => 'No', 'width' => 5],
                ['label' => 'Waktu Daftar (WIB)', 'width' => 22],
                ['label' => 'Nama', 'width' => 26],
                ['label' => 'Program Studi & Angkatan', 'width' => 30, 'wrap' => true],
                ['label' => 'WhatsApp', 'width' => 16, 'text' => true],
                ['label' => 'Motivasi', 'width' => 50, 'wrap' => true],
                ['label' => 'Status Seleksi', 'width' => 16],
            ],
            $rows
        );
    }

    protected function filteredQuery()
    {
        return Registration::query()
            ->when($this->search !== '', fn ($query) => $query->where(function ($query) {
                $query->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('study_program', 'like', '%'.$this->search.'%');
            }))
            ->when($this->statusFilter !== 'semua', fn ($query) => $query->where('status', $this->statusFilter));
    }

    public function render()
    {
        $registrations = $this->filteredQuery()->latest()->paginate(25);

        return view('livewire.admin.registrations', [
            'registrations' => $registrations,
            'statuses'      => Registration::STATUSES,
        ]);
    }
}

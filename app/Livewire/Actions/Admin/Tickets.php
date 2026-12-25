<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesModule;
use App\Models\AuditLog;
use App\Models\BugTicket;
use App\Support\Media;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Tickets extends Component
{
    use AuthorizesModule;
    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'semua';
    public string $priorityFilter = 'semua';

    public ?int $selectedId = null;
    public string $status = 'baru';
    public string $admin_note = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->canAccess('tickets'), 403);
    }

    public function open(int $id): void
    {
        $this->authorizeModule('tickets');

        $ticket = BugTicket::findOrFail($id);

        $this->selectedId = $ticket->id;
        $this->status = $ticket->status;
        $this->admin_note = (string) $ticket->admin_note;
        $this->resetValidation();
    }

    public function close(): void
    {
        $this->reset(['selectedId', 'status', 'admin_note']);
        $this->status = 'baru';
        $this->resetValidation();
    }

    public function update(): void
    {
        $this->authorizeModule('tickets');

        if (! $this->selectedId) {
            return;
        }

        $data = $this->validate([
            'status'      => ['required', 'in:'.implode(',', array_keys(BugTicket::STATUSES))],
            'admin_note'  => ['nullable', 'string', 'max:1500'],
        ]);

        $ticket = BugTicket::findOrFail($this->selectedId);
        $oldStatus = $ticket->status;

        $ticket->update([
            'status'     => $data['status'],
            'admin_note' => trim((string) ($data['admin_note'] ?? '')) ?: null,
        ]);

        AuditLog::record(
            'UPDATE',
            'TIKET',
            'memperbarui tiket '.$ticket->ticket_code.' ('.$oldStatus.' -> '.$ticket->status.')'
        );

        $this->admin_note = (string) $ticket->admin_note;
        session()->flash('status', 'Tiket '.$ticket->ticket_code.' berhasil diperbarui.');
    }

    public function delete(int $id): void
    {
        $this->authorizeModule('tickets');

        $ticket = BugTicket::findOrFail($id);
        $screenshot = $ticket->screenshot;
        $code = $ticket->ticket_code;
        $title = $ticket->title;

        $ticket->delete();
        Media::delete([$screenshot]);
        AuditLog::record('DELETE', 'TIKET', 'menghapus tiket: '.$code.' - '.$title);

        if ($this->selectedId === $id) {
            $this->close();
        }

        session()->flash('status', 'Tiket '.$code.' berhasil dihapus.');
    }

    public function render()
    {
        $counts = BugTicket::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();

        $tickets = BugTicket::query()
            ->when($this->search !== '', fn ($query) => $query->where(function ($query) {
                $query->where('ticket_code', 'like', '%'.$this->search.'%')
                    ->orWhere('title', 'like', '%'.$this->search.'%')
                    ->orWhere('reporter_name', 'like', '%'.$this->search.'%')
                    ->orWhere('description', 'like', '%'.$this->search.'%');
            }))
            ->when($this->statusFilter !== 'semua', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->priorityFilter !== 'semua', fn ($query) => $query->where('priority', $this->priorityFilter))
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);

        $selected = $this->selectedId ? BugTicket::find($this->selectedId) : null;

        return view('livewire.admin.tickets', [
            'tickets'  => $tickets,
            'selected' => $selected,
            'counts'   => [
                'total'     => array_sum($counts),
                'baru'      => $counts['baru'] ?? 0,
                'diproses'  => $counts['diproses'] ?? 0,
                'selesai'   => $counts['selesai'] ?? 0,
            ],
            'statuses'   => BugTicket::STATUSES,
            'priorities' => BugTicket::PRIORITIES,
        ]);
    }
}

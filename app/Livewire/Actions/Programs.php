<?php

namespace App\Livewire;

use App\Models\Division;
use App\Models\Program;
use App\Models\Setting;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Programs extends Component
{
    public string $filter = 'all';

    public string $statusFilter = 'all';

    public string $viewMode = 'grid';

    public ?int $selectedProgramId = null;

    public function updatedFilter($value): void
    {
        if ($value === 'all') {
            return;
        }

        if (! ctype_digit((string) $value) || ! Division::whereKey((int) $value)->exists()) {
            $this->filter = 'all';
        }
    }

    public function updatedStatusFilter($value): void
    {
        if ($value !== 'all' && ! array_key_exists((string) $value, Program::STATUSES)) {
            $this->statusFilter = 'all';
        }
    }

    public function updatedViewMode($value): void
    {
        if (! in_array($value, ['grid', 'timeline'], true)) {
            $this->viewMode = 'grid';
        }
    }

    public function selectProgram(int $id): void
    {
        $program = Program::with('division')->find($id);

        $this->selectedProgramId = $program?->id;
    }

    public function closeProgram(): void
    {
        $this->selectedProgramId = null;
    }

    public function render()
    {
        $divisions = Division::ordered()->get();

        $counts = Program::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [
            'berjalan'  => (int) ($counts['berjalan'] ?? 0),
            'mendatang' => (int) ($counts['mendatang'] ?? 0),
            'selesai'   => (int) ($counts['selesai'] ?? 0),
        ];

        $programs = Program::with('division')
            ->when($this->filter !== 'all', fn ($query) => $query->where('division_id', (int) $this->filter))
            ->when($this->statusFilter !== 'all', fn ($query) => $query->where('status', $this->statusFilter))
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->limit((int) config('hipmi.public_list_limit', 200))
            ->get();

        $selectedProgram = $this->selectedProgramId
            ? Program::with('division')->find($this->selectedProgramId)
            : null;

        $wa = preg_replace('/\D/', '', (string) Setting::get('whatsapp', ''));
        $waNumber = str_starts_with($wa, '0')
            ? '62'.substr($wa, 1)
            : (str_starts_with($wa, '8') ? '62'.$wa : $wa);

        if ($waNumber === '62000000000'
            || strlen($waNumber) < 10
            || strlen($waNumber) > 15
            || ! str_starts_with($waNumber, '62')) {
            $waNumber = '';
        }

        return view('livewire.programs', [
            'divisions'       => $divisions,
            'programs'        => $programs,
            'statusCounts'    => $statusCounts,
            'selectedProgram' => $selectedProgram,
            'waNumber'        => $waNumber,
        ]);
    }
}

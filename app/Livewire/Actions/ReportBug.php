<?php

namespace App\Livewire;

use App\Models\BugTicket;
use App\Support\Media;
use App\Support\Rules;
use App\Support\Seo;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class ReportBug extends Component
{
    use WithFileUploads;

    public string $reporter_name = '';
    public string $reporter_contact = '';
    public string $title = '';
    public string $page_url = '';
    public string $priority = 'sedang';
    public string $description = '';
    public $screenshot = null;

    public bool $submitted = false;
    public string $ticketCode = '';

    protected function rules(): array
    {
        return [
            'reporter_name'    => ['required', 'string', 'max:80'],
            'reporter_contact' => ['nullable', 'string', 'max:80'],
            'title'            => ['required', 'string', 'max:160'],
            'page_url'         => ['nullable', 'string', 'max:120'],
            'priority'         => ['required', 'in:'.implode(',', array_keys(BugTicket::PRIORITIES))],
            'description'      => ['required', 'string', 'max:1500'],
            'screenshot'       => ['nullable', ...Rules::photo()],
        ];
    }

    public function submit(): void
    {
        if ($this->submitted) {
            return;
        }

        $data = $this->validate();

        // Validasi selesai dulu; baru hit() agar percobaan gagal tidak makan kuota.
        $key = 'report-bug:'.request()->ip();

        if (RateLimiter::hit($key, 600) > 3) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'reporter_name' => "Terlalu banyak laporan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $ticket = Media::transactionWithFiles(function (array &$newPaths) use ($data) {
            $screenshot = null;

            if ($this->screenshot) {
                $screenshot = Media::storeImage($this->screenshot, 'tickets', 1600, 85);
                $newPaths[] = $screenshot;
            }

            return BugTicket::createWithCode([
                'reporter_name'    => $data['reporter_name'],
                'reporter_contact' => $data['reporter_contact'] ?: null,
                'title'            => $data['title'],
                'page_url'         => $data['page_url'] ?: null,
                'priority'         => $data['priority'],
                'description'      => $data['description'],
                'screenshot'       => $screenshot,
                'status'           => 'baru',
            ]);
        });

        $this->ticketCode = $ticket->ticket_code;
        $this->submitted = true;
        $this->reset(['reporter_name', 'reporter_contact', 'title', 'page_url', 'description', 'screenshot']);
        $this->priority = 'sedang';
        $this->resetValidation();
    }

    public function resetForm(): void
    {
        $this->reset([
            'reporter_name', 'reporter_contact', 'title', 'page_url',
            'description', 'screenshot', 'submitted', 'ticketCode',
        ]);
        $this->priority = 'sedang';
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.report-bug', [
            'priorities' => BugTicket::PRIORITIES,
        ])->layoutData(['seo' => Seo::page('report-bug')]);
    }
}

<?php

namespace App\Livewire;

use App\Models\Registration;
use App\Models\Setting;
use App\Support\Seo;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Join extends Component
{
    public string $name = '';
    public string $study_program = '';
    public string $whatsapp = '';
    public string $motivation = '';

    public bool $submitted = false;
    public string $confirmUrl = '';

    public function submitRegistration(): void
    {
        if ($this->submitted) {
            return;
        }

        $key = 'join-form:'.request()->ip();

        $this->name = trim($this->name);
        $this->study_program = trim($this->study_program);
        $this->whatsapp = trim($this->whatsapp);
        $this->motivation = trim($this->motivation);

        $data = $this->validate([
            'name'          => ['required', 'string', 'max:120'],
            'study_program' => ['nullable', 'string', 'max:120'],
            'whatsapp'      => ['required', 'string', 'regex:/^\+?[\d\s\-().]{8,20}$/'],
            'motivation'    => ['nullable', 'string', 'max:800'],
        ], [
            'name.required'          => 'Nama lengkap wajib diisi.',
            'name.max'               => 'Nama lengkap maksimal 120 karakter.',
            'study_program.max'      => 'Program studi & angkatan maksimal 120 karakter.',
            'whatsapp.required'      => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex'         => 'Format nomor WhatsApp tidak valid.',
            'motivation.max'         => 'Motivasi maksimal 800 karakter.',
        ], [
            'name'          => 'nama lengkap',
            'study_program' => 'program studi & angkatan',
            'whatsapp'      => 'nomor WhatsApp',
            'motivation'    => 'motivasi',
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
                'name' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $wa = str_starts_with($digits, '0')
            ? '62'.substr($digits, 1)
            : (str_starts_with($digits, '8') ? '62'.$digits : $digits);

        Registration::create([
            'name'          => $data['name'],
            'study_program' => $data['study_program'] ?? '',
            'whatsapp'      => $digits,
            'motivation'    => $data['motivation'] ?? '',
            'status'        => 'baru',
        ]);

        $official = Setting::whatsappNumber();

        $text = "Halo HIPMI PT, saya {$data['name']} baru saja mendaftar.\n"
            .'Prodi/Angkatan: '.($data['study_program'] ?? '')."\n"
            .'Motivasi: '.($data['motivation'] ?? '');

        $this->confirmUrl = $official
            ? 'https://wa.me/'.$official.'?text='.urlencode($text)
            : '';

        $this->submitted = true;
    }

    public function resetForm(): void
    {
        $this->reset(['name', 'study_program', 'whatsapp', 'motivation', 'submitted', 'confirmUrl']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.join', [
            'email'       => Setting::get('email'),
            'instagram'   => Setting::get('instagram'),
            'secretariat' => Setting::get('secretariat'),
        ])->layoutData(['seo' => Seo::page('join')]);
    }
}

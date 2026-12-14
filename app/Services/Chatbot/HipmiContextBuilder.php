<?php

namespace App\Services\Chatbot;

use App\Models\Business;
use App\Models\Division;
use App\Models\Information;
use App\Models\Program;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class HipmiContextBuilder
{
    public const CACHE_KEY = 'chatbot.hipmi_context';

    public const CACHE_TTL_SECONDS = 300;

    /**
     * Membangun konteks data publik HIPMI PT PalComTech untuk prompt LLM.
     * Hanya membaca data publik; data sensitif (User, Registration, dll.) tidak pernah disertakan.
     */
    public function build(): string
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
            $sections = [
                $this->buildProfileSection(),
                $this->buildDivisionsSection(),
                $this->buildProgramsSection(),
                $this->buildBusinessesSection(),
                $this->buildInformationSection(),
            ];

            return implode("\n\n", array_filter($sections));
        });
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function buildProfileSection(): string
    {
        $siteName = Setting::get('site_name', 'HIPMI PT PalComTech');
        $tagline = Setting::get('site_tagline', 'Hub Wirausaha Muda ITB PalComTech');
        $secretariat = Setting::get('secretariat', 'Sekretariat HIPMI PT · ITB PalComTech');
        $whatsapp = Setting::get('whatsapp', '');
        $email = Setting::get('email', '');
        $instagram = Setting::get('instagram', '');

        $lines = [
            '## PROFIL & KONTAK RESMI',
            "- Nama Organisasi: {$siteName}",
            "- Tagline: {$tagline}",
            "- Sekretariat: {$secretariat}",
        ];

        if ($whatsapp !== '' && $whatsapp !== '62000000000') {
            $lines[] = "- WhatsApp Resmi: https://wa.me/{$whatsapp}";
        }
        if ($email !== '') {
            $lines[] = "- Email: {$email}";
        }
        if ($instagram !== '') {
            $lines[] = "- Instagram: @{$instagram}";
        }

        $lines[] = '- Halaman Penting di Website:';
        $lines[] = '  * Beranda: /';
        $lines[] = '  * Tentang HIPMI: /tentang';
        $lines[] = '  * Bidang: /bidang';
        $lines[] = '  * Struktur Pengurus: /struktur';
        $lines[] = '  * Program Kerja: /program-kerja';
        $lines[] = '  * Informasi & Open Recruitment: /informasi';
        $lines[] = '  * Galeri Kegiatan: /galeri';
        $lines[] = '  * Bisnis & UMKM Anggota: /bisnis-umkm (pengunjung juga bisa mengajukan usaha di halaman ini)';
        $lines[] = '  * Pendaftaran Anggota / Bergabung: /bergabung';

        return implode("\n", $lines);
    }

    private function buildDivisionsSection(): string
    {
        $divisions = Division::ordered()->get();

        if ($divisions->isEmpty()) {
            return '';
        }

        $lines = ['## BIDANG / DIVISI'];
        foreach ($divisions as $division) {
            $leader = $division->leader_name ? " | Ketua: {$division->leader_name}" : '';
            $focus = $division->focus ? ' | Fokus: '.Str::limit(trim($division->focus), 140) : '';
            $learning = $division->learning ? ' | Materi: '.Str::limit(trim($division->learning), 120) : '';
            $lines[] = "- Bidang {$division->numeral} ({$division->name}){$leader}{$focus}{$learning}";
        }

        return implode("\n", $lines);
    }

    private function buildProgramsSection(): string
    {
        $programs = Program::with('division')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(30)
            ->get();

        if ($programs->isEmpty()) {
            return '';
        }

        $lines = ['## PROGRAM KERJA'];
        foreach ($programs as $program) {
            $divisionName = $program->division?->name ?? 'Umum';
            $schedule = $program->schedule ? " | Jadwal: {$program->schedule}" : '';
            $audience = $program->audience ? " | Sasaran: {$program->audience}" : '';
            $desc = $program->description ? ' | Ringkasan: '.Str::limit(trim($program->description), 140) : '';
            $lines[] = "- {$program->title} [{$program->statusLabel()}] (Bidang: {$divisionName}){$schedule}{$audience}{$desc}";
        }

        return implode("\n", $lines);
    }

    private function buildBusinessesSection(): string
    {
        $businesses = Business::active()
            ->ordered()
            ->limit(30)
            ->get();

        if ($businesses->isEmpty()) {
            return '';
        }

        $lines = ['## BISNIS & UMKM ANGGOTA AKTIF'];
        foreach ($businesses as $business) {
            $founder = $business->founder ? " | Founder: {$business->founder}" : '';
            $ig = $business->instagram ? " | IG: @{$business->instagram}" : '';
            $desc = $business->description ? ' | Deskripsi: '.Str::limit(trim($business->description), 120) : '';
            $lines[] = "- {$business->name} ({$business->category}){$founder}{$ig}{$desc}";
        }

        return implode("\n", $lines);
    }

    private function buildInformationSection(): string
    {
        $items = Information::visible()
            ->orderByDesc('is_pinned')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        if ($items->isEmpty()) {
            return '';
        }

        $lines = ['## INFORMASI & PENGUMUMAN TERKINI'];
        foreach ($items as $item) {
            $date = $item->date_label ? " | Tanggal: {$item->date_label}" : '';
            $summary = $item->summary ? ' | Ringkasan: '.Str::limit(trim($item->summary), 160) : '';
            $lines[] = "- [{$item->category}] {$item->title} (Status: {$item->statusLabel()}){$date}{$summary}";
        }

        return implode("\n", $lines);
    }
}

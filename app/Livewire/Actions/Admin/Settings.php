<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesModule;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessPhoto;
use App\Models\BusinessSubmission;
use App\Models\Division;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\Information;
use App\Models\Member;
use App\Models\Program;
use App\Models\Registration;
use App\Models\Setting;
use App\Support\Media;
use App\Support\Rules;
use App\Support\Url;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class Settings extends Component
{
    use AuthorizesModule;

    use WithFileUploads;

    public $backupFile = null;

    public string $savedAt = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->canAccess('settings'), 403);
    }

    public function updated(string $name): void
    {
        if ($name === 'backupFile') {
            $this->import();
        }
    }

    public function export()
    {
        $this->authorizeModule('settings');

        $payload = [
            'versi'         => 1,
            'dibuat'        => now()->toIso8601String(),
            'settings'      => Setting::allKeyed(),
            'divisions'     => Division::ordered()->get()->toArray(),
            'members'       => Member::ordered()->get()->toArray(),
            'programs'      => Program::with('division')->get()->toArray(),
            'information'   => Information::latest()->get()->toArray(),
            'albums'        => GalleryAlbum::with('photos')->ordered()->get()->toArray(),
            'businesses'    => Business::with('photos')->ordered()->get()->toArray(),
            'submissions'   => BusinessSubmission::latest()->get()->toArray(),
            'registrations' => Registration::latest()->get()->toArray(),
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        AuditLog::record('EXPORT', 'PENGATURAN', 'mengunduh cadangan data situs');

        return response()->streamDownload(
            function () use ($json) {
                echo $json;
            },
            'hipmi_data_backup.json',
            ['Content-Type' => 'application/json']
        );
    }

    public function import(): void
    {
        $this->authorizeModule('settings');

        if (! $this->backupFile) {
            return;
        }

        $this->validate([
            'backupFile' => ['required', 'file', 'max:10240'],
        ], [], [
            'backupFile' => 'berkas cadangan JSON',
        ]);

        try {
            $payload = json_decode(
                (string) file_get_contents($this->backupFile->getRealPath()),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\Throwable $e) {
            $this->addError('backupFile', 'Berkas bukan JSON yang valid.');
            $this->reset('backupFile');

            return;
        }

        if (! is_array($payload) || ! isset($payload['versi'], $payload['settings'])) {
            $this->addError('backupFile', 'Struktur cadangan tidak dikenali.');
            $this->reset('backupFile');

            return;
        }

        $tableRules = [
            'divisions'     => Rules::divisionRow(),
            'members'       => Rules::memberRow(true),
            'programs'      => Rules::programRow(true),
            'information'   => Rules::informationRow(true),
            'albums'        => Rules::albumRow(true),
            'businesses'    => Rules::businessRow(true),
            'submissions'   => Rules::submissionRow(true),
            'registrations' => Rules::registrationRow(true),
        ];

        foreach ($tableRules as $key => $rules) {
            if (! array_key_exists($key, $payload)) {
                continue;
            }

            if (! is_array($payload[$key])) {
                $this->addError('backupFile', ucfirst($key).' bukan daftar yang valid.');
                $this->reset('backupFile');

                return;
            }

            $error = Rules::firstRowError($payload[$key], $rules, ucfirst($key));

            if ($error !== null) {
                $this->addError('backupFile', $error);
                $this->reset('backupFile');

                return;
            }
        }

        $divisionIds = array_map(fn (array $row) => (int) $row['id'], $payload['divisions'] ?? []);
        $businessIds = array_map(fn (array $row) => (int) $row['id'], $payload['businesses'] ?? []);

        foreach (($payload['members'] ?? []) as $index => $row) {
            if (! empty($row['division_id']) && ! in_array((int) $row['division_id'], $divisionIds, true)) {
                $this->addError('backupFile', 'Members baris '.($index + 1).' merujuk divisi yang tidak ada di cadangan.');
                $this->reset('backupFile');

                return;
            }
        }

        foreach (($payload['programs'] ?? []) as $index => $row) {
            if (! empty($row['division_id']) && ! in_array((int) $row['division_id'], $divisionIds, true)) {
                $this->addError('backupFile', 'Programs baris '.($index + 1).' merujuk divisi yang tidak ada di cadangan.');
                $this->reset('backupFile');

                return;
            }
        }

        foreach (($payload['submissions'] ?? []) as $index => $row) {
            if (! empty($row['business_id']) && ! in_array((int) $row['business_id'], $businessIds, true)) {
                $this->addError('backupFile', 'Submissions baris '.($index + 1).' merujuk usaha yang tidak ada di cadangan.');
                $this->reset('backupFile');

                return;
            }

            if (($row['status'] ?? null) === 'disetujui' && empty($row['business_id'])) {
                $this->addError('backupFile', 'Submissions baris '.($index + 1).' disetujui tetapi tidak punya usaha.');
                $this->reset('backupFile');

                return;
            }
        }

        // Index unik business_id baru akan menolak baris kedua di tengah
        // transaksi (500). Tolak lebih awal supaya data lama tetap utuh.
        $duplicateBusinessIds = collect($payload['submissions'] ?? [])
            ->pluck('business_id')
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->duplicates()
            ->unique()
            ->values();

        if ($duplicateBusinessIds->isNotEmpty()) {
            $this->addError(
                'backupFile',
                'business_id ganda di file cadangan: '.$duplicateBusinessIds->implode(', ').'. Perbaiki cadangan sebelum mengimpor.'
            );
            $this->reset('backupFile');

            return;
        }

        // Numeral divisi dipakai sebagai kunci pengurus; duplikat membuat
        // anggota pindah ke divisi yang salah saat struktur diimpor.
        $duplicateNumerals = collect($payload['divisions'] ?? [])
            ->pluck('numeral')
            ->filter(fn ($numeral) => $numeral !== null && $numeral !== '')
            ->duplicates()
            ->unique()
            ->values();

        if ($duplicateNumerals->isNotEmpty()) {
            $this->addError(
                'backupFile',
                'Numeral divisi ganda di file cadangan: '.$duplicateNumerals->implode(', ').'. Perbaiki cadangan sebelum mengimpor.'
            );
            $this->reset('backupFile');

            return;
        }

        $oldPaths = $this->currentFilePaths();

        Media::transactionWithFiles(function (array &$newPaths) use ($payload) {
            // Hapus data lama sebelum memulihkan, hanya untuk tabel yang memang
            // ada di cadangan. Urutan: child → parent agar FK tidak melanggar.
            if (array_key_exists('submissions', $payload)) {
                BusinessSubmission::query()->delete();
            }

            if (array_key_exists('businesses', $payload)) {
                BusinessSubmission::whereNotNull('business_id')
                    ->update(['status' => 'menunggu', 'business_id' => null]);
                BusinessPhoto::query()->delete();
                Business::query()->delete();
            }

            if (array_key_exists('albums', $payload)) {
                GalleryPhoto::query()->delete();
                GalleryAlbum::query()->delete();
            }

            if (array_key_exists('members', $payload)) {
                Member::query()->delete();
            }

            if (array_key_exists('programs', $payload)) {
                Program::query()->delete();
            }

            if (array_key_exists('information', $payload)) {
                Information::query()->delete();
            }

            if (array_key_exists('registrations', $payload)) {
                Registration::query()->delete();
            }

            // Divisi adalah parent; hanya hapus ketika kedua child-nya ikut di-backup.
            if (array_key_exists('divisions', $payload)
                && array_key_exists('members', $payload)
                && array_key_exists('programs', $payload)) {
                Division::query()->delete();
            }

            foreach (($payload['settings'] ?? []) as $key => $value) {
                Setting::put((string) $key, is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE));
            }

            $divisionMap = [];

            foreach (($payload['divisions'] ?? []) as $row) {
                $division = Division::updateOrCreate(
                    ['id' => $row['id']],
                    $this->pickFields($row, ['numeral', 'name', 'short_name', 'color', 'icon', 'focus', 'learning', 'leader_name', 'sort_order'])
                );
                $this->restoreTimestamps($division, $row);

                $divisionMap[$row['id']] = $division->id;
            }

            foreach (($payload['members'] ?? []) as $row) {
                $attrs = $this->pickFields($row, [
                    'group', 'name', 'position', 'profile_type', 'photo', 'expertise',
                    'study_program', 'year', 'faculty', 'nidn', 'business', 'cv_url',
                    'portfolio_url', 'linkedin', 'instagram', 'mods', 'sort_order',
                ]);
                $attrs['division_id'] = ! empty($row['division_id'])
                    ? ($divisionMap[$row['division_id']] ?? null)
                    : null;

                $member = Member::updateOrCreate(['id' => $row['id']], $attrs);
                $this->restoreTimestamps($member, $row);
            }

            foreach (($payload['programs'] ?? []) as $row) {
                $divisionId = $divisionMap[$row['division_id']] ?? null;

                if (! $divisionId) {
                    continue;
                }

                $attrs = $this->pickFields($row, ['title', 'description', 'schedule', 'audience', 'status', 'sort_order']);
                $attrs['division_id'] = $divisionId;

                $program = Program::updateOrCreate(['id' => $row['id']], $attrs);
                $this->restoreTimestamps($program, $row);
            }

            foreach (($payload['information'] ?? []) as $row) {
                $attrs = $this->pickFields($row, [
                    'title', 'category', 'date_label', 'status', 'previous_status', 'summary', 'description',
                    'action_label', 'action_url', 'banner', 'is_pinned', 'is_hidden',
                ]);
                $attrs['action_url'] = Url::external($attrs['action_url'] ?? null) ?? '';

                $information = Information::updateOrCreate(['id' => $row['id']], $attrs);
                $this->restoreTimestamps($information, $row);
            }

            foreach (($payload['albums'] ?? []) as $row) {
                $album = GalleryAlbum::updateOrCreate(['id' => $row['id']], $this->pickFields($row, [
                    'title', 'date_label', 'category', 'color', 'description', 'is_pinned', 'sort_order',
                ]));
                $this->restoreTimestamps($album, $row);

                $album->photos()->delete();

                foreach (($row['photos'] ?? []) as $index => $photo) {
                    $albumPhoto = GalleryPhoto::create([
                        'gallery_album_id' => $album->id,
                        'path'             => $photo['path'],
                        'sort_order'       => $photo['sort_order'] ?? $index,
                    ]);
                    $this->restoreTimestamps($albumPhoto, $photo);
                }
            }

            $businessMap = [];

            foreach (($payload['businesses'] ?? []) as $row) {
                $business = Business::updateOrCreate(['id' => $row['id']], $this->pickFields($row, [
                    'name', 'category', 'color', 'founder', 'description',
                    'instagram', 'whatsapp', 'logo', 'is_active', 'sort_order',
                ]));
                $this->restoreTimestamps($business, $row);

                $businessMap[$row['id']] = $business->id;

                $business->photos()->delete();

                foreach (($row['photos'] ?? []) as $index => $photo) {
                    $businessPhoto = BusinessPhoto::create([
                        'business_id' => $business->id,
                        'path'        => $photo['path'],
                        'sort_order'  => $photo['sort_order'] ?? $index,
                    ]);
                    $this->restoreTimestamps($businessPhoto, $photo);
                }
            }

            foreach (($payload['submissions'] ?? []) as $row) {
                $attrs = $this->pickFields($row, [
                    'brand', 'category', 'description', 'founder', 'study_program',
                    'year', 'nim', 'whatsapp', 'instagram', 'status', 'business_id', 'photos',
                ]);
                $attrs['business_id'] = ! empty($row['business_id'])
                    ? ($businessMap[$row['business_id']] ?? null)
                    : null;

                $submission = BusinessSubmission::updateOrCreate(['id' => $row['id']], $attrs);
                $this->restoreTimestamps($submission, $row);
            }

            foreach (($payload['registrations'] ?? []) as $row) {
                $registration = Registration::updateOrCreate(['id' => $row['id']], $this->pickFields($row, [
                    'name', 'study_program', 'whatsapp', 'motivation', 'status',
                ]));
                $this->restoreTimestamps($registration, $row);
            }
        });

        Media::delete($oldPaths, $this->currentFilePaths());

        $this->reset('backupFile');
        $this->touch();

        AuditLog::record('IMPORT', 'PENGATURAN', 'memulihkan data dari cadangan JSON');
        session()->flash('status', 'Cadangan data berhasil diimpor.');
    }

    public function reloadData(): void
    {
        $this->reset('backupFile');
        $this->touch();
        session()->flash('status', 'Data dimuat ulang dari server.');
    }

    /** Kumpulkan path file lokal yang sedang direferensikan tabel konten. */
    protected function currentFilePaths(): array
    {
        $paths = array_merge(
            Member::query()->pluck('photo')->all(),
            Information::query()->pluck('banner')->all(),
            GalleryPhoto::query()->pluck('path')->all(),
            Business::query()->pluck('logo')->all(),
            BusinessPhoto::query()->pluck('path')->all()
        );

        foreach (BusinessSubmission::query()->pluck('photos') as $photos) {
            $paths = array_merge($paths, (array) $photos);
        }

        return array_values(array_unique(array_filter($paths, 'is_string')));
    }

    /** Ambil hanya kunci yang boleh diisi dari satu baris cadangan. */
    protected function pickFields(array $row, array $keys): array
    {
        return array_intersect_key($row, array_flip($keys));
    }

    /** Kembalikan waktu asli dari cadangan tanpa ikut mengubah updated_at. */
    protected function restoreTimestamps($model, array $row): void
    {
        $timestamps = array_intersect_key($row, array_flip(['created_at', 'updated_at']));

        if ($timestamps === []) {
            return;
        }

        $model->timestamps = false;
        $model->forceFill($timestamps)->save();
        $model->timestamps = true;
    }

    protected function touch(): void
    {
        $this->savedAt = now()->format('H:i:s');
    }

    public function render()
    {
        return view('livewire.admin.settings');
    }
}

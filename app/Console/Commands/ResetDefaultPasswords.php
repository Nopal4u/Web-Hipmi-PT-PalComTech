<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetDefaultPasswords extends Command
{
    protected $signature = 'hipmi:reset-default-passwords {--dry-run : Hanya tampilkan akun terdampak, tanpa mengubah data}';

    protected $description = 'Reset password admin yang masih memakai password bawaan lama';

    public function handle(): int
    {
        $affected = User::all()->filter(
            fn (User $user) => Hash::check('hipmi2026', $user->password)
        );

        if ($affected->isEmpty()) {
            $this->info('Tidak ada akun yang masih memakai password bawaan lama.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->warn('Mode dry-run: tidak ada data yang diubah.');
        }

        $rows = [];

        foreach ($affected as $user) {
            $newPassword = $dryRun ? '(tidak diubah)' : Str::password(16);

            if (! $dryRun) {
                $user->update([
                    'password'             => $newPassword,
                    'must_change_password' => true,
                ]);

                if (config('session.driver') === 'database') {
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                }
            }

            $rows[] = [$user->username, $newPassword];
        }

        $this->table(['username', 'password baru'], $rows);

        return self::SUCCESS;
    }
}

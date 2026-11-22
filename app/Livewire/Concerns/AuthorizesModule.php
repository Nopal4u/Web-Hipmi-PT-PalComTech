<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Str;

trait AuthorizesModule
{
    /**
     * Livewire tidak menjalankan mount() pada request update, jadi hak akses
     * harus diperiksa ulang setiap kali komponen di-hydrate.
     */
    public function booted(): void
    {
        $this->authorizeModule($this->moduleName());
    }

    protected function moduleName(): string
    {
        return static::class === \App\Livewire\Admin\ChangePassword::class
            ? 'password'
            : Str::lower(class_basename(static::class));
    }

    protected function authorizeModule(string $module): void
    {
        $user = auth()->user();

        abort_unless(
            $user && $user->is_active && $user->canAccess($module),
            403
        );
    }
}

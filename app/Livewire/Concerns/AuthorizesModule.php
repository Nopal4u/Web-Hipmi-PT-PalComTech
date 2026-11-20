<?php

namespace App\Livewire\Concerns;

trait AuthorizesModule
{
    protected function authorizeModule(string $module): void
    {
        $user = auth()->user();

        abort_unless(
            $user && $user->is_active && $user->canAccess($module),
            403
        );
    }
}

<?php

namespace App\Livewire;

use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class About extends Component
{
    public function render()
    {
        return view('livewire.about')->layoutData(['seo' => Seo::page('about')]);
    }
}

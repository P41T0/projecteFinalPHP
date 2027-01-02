<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\ShowsSessionErrors;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::auth')]
class TwoFactorChallenge extends Component
{
    use ShowsSessionErrors;

    public function render(): View
    {
        return view('livewire.auth.two-factor-challenge');
    }
}

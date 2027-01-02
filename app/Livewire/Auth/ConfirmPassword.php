<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\ShowsSessionErrors;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::auth')]
#[Title('account.confirm_password')]
class ConfirmPassword extends Component
{
    use ShowsSessionErrors;

    public function render(): View
    {
        return view('livewire.auth.confirm-password');
    }
}

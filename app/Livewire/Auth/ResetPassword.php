<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\ShowsSessionErrors;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::auth')]
class ResetPassword extends Component
{
    use ShowsSessionErrors;

    #[Locked]
    public string $token = '';

    #[Locked]
    public string $email = '';

    public function mount(string $token = ''): void
    {
        $this->token = $token;

        $email = old('email', request()->query('email', ''));
        $this->email = is_string($email) ? $email : '';
    }

    public function render(): View
    {
        return view('livewire.auth.reset-password');
    }
}

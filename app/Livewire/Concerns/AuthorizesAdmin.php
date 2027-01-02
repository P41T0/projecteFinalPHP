<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

trait AuthorizesAdmin
{
    // Runs on the first render and on every update, so each action is authorized. Like the
    // route middleware, it hides administration from other visitors with a 404.
    public function bootAuthorizesAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->isAdmin(), 404);
    }
}

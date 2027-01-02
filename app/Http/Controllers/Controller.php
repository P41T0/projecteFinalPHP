<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

abstract class Controller
{
    protected function authorizeAdmin(): void
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);
        Gate::forUser($user)->authorize('manage', $user);
    }
}

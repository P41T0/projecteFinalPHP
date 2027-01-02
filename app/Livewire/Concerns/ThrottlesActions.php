<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

trait ThrottlesActions
{
    // Livewire requests do not use route throttle middleware, so actions are limited per user here.
    protected function throttle(string $action, int $maxPerMinute): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $key = 'livewire:'.$action.':'.$user->id;
        abort_if(RateLimiter::tooManyAttempts($key, $maxPerMinute), 429);
        RateLimiter::hit($key);

        return $user;
    }
}

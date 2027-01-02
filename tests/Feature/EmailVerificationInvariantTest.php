<?php

use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;

test('users implement the email verification invariant', function () {
    $user = User::factory()->create(['email_verified_at' => null]);

    expect($user)->toBeInstanceOf(MustVerifyEmail::class)
        ->and($user->hasVerifiedEmail())->toBeFalse();
});

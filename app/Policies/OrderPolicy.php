<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }

    public function update(User $user, Order $order): bool
    {
        return $order->is_open && $order->user_id === $user->id;
    }

    public function confirm(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }

    public function collect(User $user, Order $order): bool
    {
        return $user->isAdmin() && ! $order->is_open;
    }
}

<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function create(User $user): bool
    {
        return $user->isCustomer() && $user->isVerified();
    }

    public function view(User $user, Order $order): bool
    {
        if ($user->isCustomer()) {
            return $user->isVerified()
                && $order->customer_id === $user->id;
        }

        if ($user->isDriver()) {
            return $user->isVerified()
                && $order->driver_id === $user->id;
        }

        return false;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->isCustomer()
            && $user->isVerified()
            && $order->customer_id === $user->id
            && $order->status === 'open';
    }

    public function take(User $user, Order $order): bool
    {
        return $user->isDriver()
            && $user->isVerified()
            && $order->status === 'open'
            && $order->driver_id === null;
    }

    public function updateStatus(User $user, Order $order): bool
    {
        return $user->isDriver()
            && $user->isVerified()
            && $order->driver_id === $user->id;
    }

    public function review(User $user, Order $order): bool
    {
        return $user->isCustomer()
            && $user->isVerified()
            && $order->customer_id === $user->id
            && $order->driver_id !== null
            && $order->status === 'completed'
            && ! $order->review;
    }
}

<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function update(User $user, Order $order): bool
    {
        return $order->isDraft();
    }

    /**
     * Anyone can process orders. Cancelling one the customer already had
     * confirmed is a manager's decision.
     */
    public function transition(User $user, Order $order, OrderStatus $to): bool
    {
        return $to !== OrderStatus::Cancelled || $order->isDraft() || $user->isManager();
    }
}

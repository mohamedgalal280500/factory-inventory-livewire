<?php

namespace App\Exceptions;

use App\Enums\OrderStatus;
use App\Models\Order;

final class InvalidOrderStateException extends BusinessRuleException
{
    public static function cannotMove(Order $order, OrderStatus $to): self
    {
        return new self("Order {$order->number} is {$order->status->value} and cannot be moved to {$to->value}.");
    }

    public static function notEditable(Order $order): self
    {
        return new self("Order {$order->number} is {$order->status->value}. Only draft orders can be edited.");
    }

    public static function empty(Order $order): self
    {
        return new self("Order {$order->number} has no products. Add at least one before confirming it.");
    }
}

<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    /**
     * Every possible move, so an accidental change to the workflow fails here.
     */
    public function test_only_the_documented_transitions_are_allowed(): void
    {
        $allowed = [
            'draft' => ['confirmed', 'cancelled'],
            'confirmed' => ['processing', 'cancelled'],
            'processing' => ['shipped', 'cancelled'],
            'shipped' => ['delivered'],
            'delivered' => [],
            'cancelled' => [],
        ];

        foreach (OrderStatus::cases() as $from) {
            foreach (OrderStatus::cases() as $to) {
                $this->assertSame(
                    in_array($to->value, $allowed[$from->value], true),
                    $from->canTransitionTo($to),
                    "{$from->value} -> {$to->value}",
                );
            }
        }
    }

    public function test_stock_is_only_held_between_confirmation_and_shipping(): void
    {
        $holding = array_filter(OrderStatus::cases(), fn (OrderStatus $status): bool => $status->holdsReservation());

        $this->assertSame([OrderStatus::Confirmed, OrderStatus::Processing], array_values($holding));
    }
}

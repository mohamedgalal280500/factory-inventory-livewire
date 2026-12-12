<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Processing, self::Cancelled],
            self::Processing => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered],
            self::Delivered, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    /**
     * Stock is set aside from confirmation until the goods leave the warehouse.
     */
    public function holdsReservation(): bool
    {
        return in_array($this, [self::Confirmed, self::Processing], true);
    }

    /**
     * @return array<int, self>
     */
    public static function open(): array
    {
        return [self::Draft, self::Confirmed, self::Processing, self::Shipped];
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Label for the button that moves an order into this status.
     */
    public function actionLabel(): string
    {
        return match ($this) {
            self::Confirmed => 'Confirm order',
            self::Processing => 'Start processing',
            self::Shipped => 'Mark as shipped',
            self::Delivered => 'Mark as delivered',
            self::Cancelled => 'Cancel order',
            self::Draft => $this->label(),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Confirmed => 'blue',
            self::Processing => 'amber',
            self::Shipped => 'indigo',
            self::Delivered => 'green',
            self::Cancelled => 'red',
        };
    }
}

<?php

namespace App\Enums;

enum MovementType: string
{
    case Receipt = 'receipt';
    case Shipment = 'shipment';
    case Scrap = 'scrap';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Receipt => 'green',
            self::Shipment => 'blue',
            self::Scrap => 'red',
            self::Adjustment => 'amber',
        };
    }

    /**
     * Turn an entered quantity into the signed change it makes to stock on hand.
     * Adjustments are entered already signed, because they correct in both directions.
     */
    public function signed(int $quantity): int
    {
        return match ($this) {
            self::Receipt, self::Adjustment => $quantity,
            self::Shipment, self::Scrap => -$quantity,
        };
    }
}

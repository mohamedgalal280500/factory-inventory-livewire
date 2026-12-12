<?php

namespace App\DataTransferObjects;

use App\Enums\MovementType;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use InvalidArgumentException;

final class StockMovementData
{
    public function __construct(
        public readonly Product $product,
        public readonly MovementType $type,
        public readonly int $quantity,
        public readonly User $user,
        public readonly ?string $reason = null,
        public readonly ?Order $order = null,
    ) {
        if ($quantity === 0 || ($quantity < 0 && $type !== MovementType::Adjustment)) {
            throw new InvalidArgumentException("[{$quantity}] is not a valid quantity for a {$type->value}.");
        }
    }
}

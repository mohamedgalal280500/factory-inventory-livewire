<?php

namespace App\DataTransferObjects;

use InvalidArgumentException;

final class OrderLineData
{
    public function __construct(
        public readonly int $productId,
        public readonly int $quantity,
    ) {
        if ($quantity < 1) {
            throw new InvalidArgumentException('An order line needs a quantity of at least 1.');
        }
    }
}

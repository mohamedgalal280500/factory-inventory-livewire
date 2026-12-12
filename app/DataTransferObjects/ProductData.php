<?php

namespace App\DataTransferObjects;

use App\Enums\ProductType;
use App\Enums\UnitOfMeasure;

final class ProductData
{
    public function __construct(
        public readonly string $sku,
        public readonly string $name,
        public readonly ?string $description,
        public readonly ProductType $type,
        public readonly UnitOfMeasure $unit,
        public readonly int $priceCents,
        public readonly int $reorderLevel,
    ) {}
}

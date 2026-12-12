<?php

namespace App\DataTransferObjects;

use Carbon\CarbonImmutable;

final class OrderData
{
    /**
     * @param  array<int, OrderLineData>  $lines
     */
    public function __construct(
        public readonly int $customerId,
        public readonly array $lines,
        public readonly ?CarbonImmutable $dueDate = null,
        public readonly ?string $notes = null,
    ) {}
}

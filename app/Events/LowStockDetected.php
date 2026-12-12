<?php

namespace App\Events;

use App\Models\LowStockAlert;

final class LowStockDetected
{
    public function __construct(public readonly LowStockAlert $alert) {}
}

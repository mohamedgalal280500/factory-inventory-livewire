<?php

namespace App\Policies;

use App\Enums\MovementType;
use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function create(User $user): bool
    {
        return $user->isManager();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->isManager();
    }

    /**
     * Everyone records goods coming in and scrap. Correcting a count is a
     * manager's job, and shipments are only ever recorded by shipping an order.
     */
    public function recordMovement(User $user, Product $product, MovementType $type): bool
    {
        return match ($type) {
            MovementType::Receipt, MovementType::Scrap => true,
            MovementType::Adjustment => $user->isManager(),
            MovementType::Shipment => false,
        };
    }
}

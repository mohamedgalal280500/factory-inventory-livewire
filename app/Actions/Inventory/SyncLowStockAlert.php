<?php

namespace App\Actions\Inventory;

use App\Events\LowStockDetected;
use App\Models\Product;

/**
 * Opens or resolves a product's low-stock alert to match its current level.
 *
 * Call it with the product row locked, in the same transaction as the change:
 * the lock is what keeps a product from ever having two open alerts.
 */
final class SyncLowStockAlert
{
    public function handle(Product $product): void
    {
        $openAlert = $product->openLowStockAlert()->first();

        if ($product->isLowOnStock() && $openAlert === null) {
            $alert = $product->lowStockAlerts()->create([
                'available_quantity' => $product->available_quantity,
                'reorder_level' => $product->reorder_level,
            ]);

            event(new LowStockDetected($alert));
        }

        if (! $product->isLowOnStock() && $openAlert !== null) {
            $openAlert->update(['resolved_at' => now()]);
        }
    }
}

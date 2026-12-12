<?php

namespace App\Actions\Inventory;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\ProductUnavailableException;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Sets available stock aside for an order without moving it.
 */
final class ReserveStock
{
    public function __construct(private SyncLowStockAlert $syncLowStockAlert) {}

    public function handle(Product $product, int $quantity): void
    {
        DB::transaction(function () use ($product, $quantity): void {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ($product->isArchived()) {
                throw ProductUnavailableException::archived($product);
            }

            if ($quantity > $product->available_quantity) {
                throw InsufficientStockException::for($product, $quantity);
            }

            $product->quantity_reserved += $quantity;
            $product->save();

            $this->syncLowStockAlert->handle($product);
        });
    }
}

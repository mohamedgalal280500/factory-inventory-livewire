<?php

namespace App\Actions\Inventory;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Makes stock that was reserved for a cancelled order available again.
 */
final class ReleaseStock
{
    public function __construct(private SyncLowStockAlert $syncLowStockAlert) {}

    public function handle(Product $product, int $quantity): void
    {
        DB::transaction(function () use ($product, $quantity): void {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            $product->quantity_reserved -= $quantity;
            $product->save();

            $this->syncLowStockAlert->handle($product);
        });
    }
}

<?php

namespace App\Actions\Inventory;

use App\Exceptions\ProductUnavailableException;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Hides a product from new orders. Products are never deleted, because
 * orders and the stock ledger keep referring to them.
 */
final class ArchiveProduct
{
    public function __construct(private SyncLowStockAlert $syncLowStockAlert) {}

    public function handle(Product $product): void
    {
        DB::transaction(function () use ($product): void {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ($product->quantity_reserved > 0) {
                throw ProductUnavailableException::reserved($product);
            }

            $product->archived_at = now();
            $product->save();

            $this->syncLowStockAlert->handle($product);
        });
    }
}

<?php

namespace App\Actions\Inventory;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

final class RestoreProduct
{
    public function __construct(private SyncLowStockAlert $syncLowStockAlert) {}

    public function handle(Product $product): void
    {
        DB::transaction(function () use ($product): void {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            $product->archived_at = null;
            $product->save();

            $this->syncLowStockAlert->handle($product);
        });
    }
}

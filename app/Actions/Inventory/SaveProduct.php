<?php

namespace App\Actions\Inventory;

use App\DataTransferObjects\ProductData;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

final class SaveProduct
{
    public function __construct(private SyncLowStockAlert $syncLowStockAlert) {}

    public function handle(ProductData $data, ?Product $product = null): Product
    {
        return DB::transaction(function () use ($data, $product): Product {
            $product = $product === null
                ? new Product
                : Product::query()->lockForUpdate()->findOrFail($product->id);

            $product->fill([
                'sku' => $data->sku,
                'name' => $data->name,
                'description' => $data->description,
                'type' => $data->type,
                'unit' => $data->unit,
                'price_cents' => $data->priceCents,
                'reorder_level' => $data->reorderLevel,
            ])->save();

            // A new reorder level can open or resolve an alert on its own.
            $this->syncLowStockAlert->handle($product);

            return $product;
        });
    }
}

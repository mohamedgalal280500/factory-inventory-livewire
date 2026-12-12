<?php

namespace App\Actions\Inventory;

use App\DataTransferObjects\StockMovementData;
use App\Enums\MovementType;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\ProductUnavailableException;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/**
 * The only way stock on hand changes.
 */
final class RecordStockMovement
{
    public function __construct(private SyncLowStockAlert $syncLowStockAlert) {}

    public function handle(StockMovementData $data): StockMovement
    {
        return DB::transaction(function () use ($data): StockMovement {
            $product = Product::query()->lockForUpdate()->findOrFail($data->product->id);

            if ($product->isArchived()) {
                throw ProductUnavailableException::archived($product);
            }

            $change = $data->type->signed($data->quantity);
            $onHand = $product->quantity_on_hand + $change;
            // Goods being shipped were reserved when the order was confirmed.
            $reserved = $product->quantity_reserved - ($data->type === MovementType::Shipment ? $data->quantity : 0);

            if ($reserved < 0 || $onHand < $reserved) {
                throw InsufficientStockException::for($product, abs($change));
            }

            $product->quantity_on_hand = $onHand;
            $product->quantity_reserved = $reserved;
            $product->save();

            $movement = $product->stockMovements()->create([
                'user_id' => $data->user->id,
                'order_id' => $data->order?->id,
                'type' => $data->type,
                'quantity' => $change,
                'balance_after' => $onHand,
                'reason' => $data->reason,
            ]);

            $this->syncLowStockAlert->handle($product);

            return $movement;
        });
    }
}

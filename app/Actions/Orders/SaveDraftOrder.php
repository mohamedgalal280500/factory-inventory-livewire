<?php

namespace App\Actions\Orders;

use App\DataTransferObjects\OrderData;
use App\DataTransferObjects\OrderLineData;
use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Exceptions\InvalidOrderStateException;
use App\Exceptions\ProductUnavailableException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Creates a draft order, or replaces the contents of an existing draft.
 * Prices are copied from the products on every save and fixed once the order is confirmed.
 */
final class SaveDraftOrder
{
    public function handle(OrderData $data, User $user, ?Order $order = null): Order
    {
        return DB::transaction(function () use ($data, $user, $order): Order {
            $order = $order === null ? $this->newDraft($user) : $this->lockDraft($order);
            $items = $this->pricedItems($data->lines);

            $order->fill([
                'customer_id' => $data->customerId,
                'due_date' => $data->dueDate,
                'notes' => $data->notes,
                'total_cents' => $items->sum(fn (array $item): int => $item['quantity'] * $item['unit_price_cents']),
            ]);

            $isNew = ! $order->exists;
            $order->save();

            if ($isNew) {
                $order->statusChanges()->create(['user_id' => $user->id, 'to_status' => OrderStatus::Draft]);
            }

            $order->items()->delete();
            $order->items()->createMany($items);

            return $order;
        });
    }

    private function newDraft(User $user): Order
    {
        return new Order(['status' => OrderStatus::Draft, 'created_by' => $user->id]);
    }

    private function lockDraft(Order $order): Order
    {
        $order = Order::query()->lockForUpdate()->findOrFail($order->id);

        if (! $order->isDraft()) {
            throw InvalidOrderStateException::notEditable($order);
        }

        return $order;
    }

    /**
     * @param  array<int, OrderLineData>  $lines
     * @return Collection<int, array{product_id: int, quantity: int, unit_price_cents: int}>
     */
    private function pricedItems(array $lines): Collection
    {
        $products = Product::query()
            ->active()
            ->where('type', ProductType::FinishedGood)
            ->findMany(array_map(fn (OrderLineData $line): int => $line->productId, $lines))
            ->keyBy('id');

        return collect($lines)->map(function (OrderLineData $line) use ($products): array {
            $product = $products->get($line->productId) ?? throw ProductUnavailableException::notForSale();

            return [
                'product_id' => $product->id,
                'quantity' => $line->quantity,
                'unit_price_cents' => $product->price_cents,
            ];
        });
    }
}

<?php

namespace App\Actions\Orders;

use App\Actions\Inventory\RecordStockMovement;
use App\Actions\Inventory\ReleaseStock;
use App\Actions\Inventory\ReserveStock;
use App\DataTransferObjects\StockMovementData;
use App\Enums\MovementType;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderStateException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Moves an order through its workflow together with the stock it affects.
 * Either everything happens or nothing does.
 */
final class TransitionOrder
{
    public function __construct(
        private ReserveStock $reserveStock,
        private ReleaseStock $releaseStock,
        private RecordStockMovement $recordStockMovement,
    ) {}

    public function handle(Order $order, OrderStatus $to, User $user, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $to, $user, $note): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $from = $order->status;

            if (! $from->canTransitionTo($to)) {
                throw InvalidOrderStateException::cannotMove($order, $to);
            }

            // Always lock products in the same order, so two orders that share
            // products wait for each other instead of deadlocking.
            $items = $order->items()->with('product')->orderBy('product_id')->get();

            if ($to === OrderStatus::Confirmed) {
                $this->reserve($order, $items);
            } elseif ($to === OrderStatus::Shipped) {
                $this->ship($order, $items, $user);
            } elseif ($to === OrderStatus::Cancelled && $from->holdsReservation()) {
                $this->release($items);
            }

            $order->update(['status' => $to]);
            $order->statusChanges()->create([
                'user_id' => $user->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
            ]);

            return $order;
        });
    }

    /**
     * @param  Collection<int, OrderItem>  $items
     */
    private function reserve(Order $order, Collection $items): void
    {
        if ($items->isEmpty()) {
            throw InvalidOrderStateException::empty($order);
        }

        $items->each(fn (OrderItem $item) => $this->reserveStock->handle($item->product, $item->quantity));
    }

    /**
     * @param  Collection<int, OrderItem>  $items
     */
    private function ship(Order $order, Collection $items, User $user): void
    {
        $items->each(fn (OrderItem $item) => $this->recordStockMovement->handle(new StockMovementData(
            product: $item->product,
            type: MovementType::Shipment,
            quantity: $item->quantity,
            user: $user,
            order: $order,
        )));
    }

    /**
     * @param  Collection<int, OrderItem>  $items
     */
    private function release(Collection $items): void
    {
        $items->each(fn (OrderItem $item) => $this->releaseStock->handle($item->product, $item->quantity));
    }
}

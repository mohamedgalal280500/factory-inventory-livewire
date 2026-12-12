<?php

namespace App\Http\Livewire\Orders;

use App\Actions\Orders\TransitionOrder;
use App\Enums\OrderStatus;
use App\Http\Livewire\Concerns\ReportsBusinessRules;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class OrderShow extends Component
{
    use AuthorizesRequests;
    use ReportsBusinessRules;

    public Order $order;

    public bool $confirmingCancellation = false;

    public string $cancellationReason = '';

    public function moveTo(string $status, TransitionOrder $transitionOrder): void
    {
        $status = OrderStatus::tryFrom($status);

        // Cancelling needs a reason, so it has its own method.
        abort_if($status === null || $status === OrderStatus::Cancelled, 404);

        $this->transition($transitionOrder, $status);
    }

    public function cancel(TransitionOrder $transitionOrder): void
    {
        $this->validate(['cancellationReason' => ['required', 'string', 'max:255']]);

        $this->transition($transitionOrder, OrderStatus::Cancelled, trim($this->cancellationReason));
        $this->reset('confirmingCancellation', 'cancellationReason');
    }

    public function render(): View
    {
        $this->order->load(['customer', 'creator', 'items.product', 'statusChanges.user']);

        $transitions = array_filter(
            $this->order->status->allowedTransitions(),
            fn (OrderStatus $status): bool => Auth::user()->can('transition', [$this->order, $status]),
        );

        return view('livewire.orders.order-show', [
            'nextStatuses' => array_filter($transitions, fn (OrderStatus $status): bool => $status !== OrderStatus::Cancelled),
            'canCancel' => in_array(OrderStatus::Cancelled, $transitions, true),
        ])->layoutData(['header' => "Order {$this->order->number}"]);
    }

    private function transition(TransitionOrder $transitionOrder, OrderStatus $to, ?string $note = null): void
    {
        $this->authorize('transition', [$this->order, $to]);

        if ($this->attempt(fn () => $transitionOrder->handle($this->order, $to, Auth::user(), $note))) {
            $this->banner("Order {$this->order->number} is now {$to->value}.");
        }

        // Also after a refusal: someone else may have moved the order in the meantime.
        $this->order->refresh();
    }
}

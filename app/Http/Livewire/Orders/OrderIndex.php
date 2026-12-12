<?php

namespace App\Http\Livewire\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class OrderIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    /**
     * @var array<string, array{except: string}>
     */
    protected $queryString = [
        'search' => ['except' => ''],
        'status' => ['except' => ''],
    ];

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $orders = Order::query()
            ->with('customer')
            ->withCount('items')
            ->when(OrderStatus::tryFrom($this->status), fn (Builder $query, OrderStatus $status) => $query->where('status', $status))
            ->when(trim($this->search), fn (Builder $query, string $term) => $query->search($term))
            ->latest('id')
            ->paginate(15);

        return view('livewire.orders.order-index', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
        ])->layoutData(['header' => 'Orders']);
    }
}

<?php

namespace App\Http\Livewire;

use App\Enums\OrderStatus;
use App\Models\LowStockAlert;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Dashboard extends Component
{
    public function render(): View
    {
        return view('livewire.dashboard', [
            'openStatuses' => OrderStatus::open(),
            'orderCounts' => Order::query()
                ->toBase()
                ->select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status'),
            'stockValueCents' => (int) Product::query()->sum(DB::raw('quantity_on_hand * price_cents')),
            'alertCount' => LowStockAlert::query()->open()->count(),
            'alerts' => LowStockAlert::query()->open()->with('product')->latest('id')->limit(8)->get(),
            'movements' => StockMovement::query()->with('product')->latest('id')->limit(8)->get(),
        ])->layoutData(['header' => 'Dashboard']);
    }
}

<?php

namespace Database\Seeders;

use App\Actions\Orders\SaveDraftOrder;
use App\Actions\Orders\TransitionOrder;
use App\DataTransferObjects\OrderData;
use App\DataTransferObjects\OrderLineData;
use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Orders go through the same actions as in the app, so stock,
 * the ledger, reservations and alerts all agree with each other.
 */
class OrderSeeder extends Seeder
{
    private const WORKFLOW = ['confirmed', 'processing', 'shipped', 'delivered'];

    /**
     * Days ago, customer, final status, due in days from today, products.
     */
    private const ORDERS = [
        [38, 'Harbour Logistics', 'delivered', -24, ['FG-RACK-BEAM' => 120, 'FG-RACK-FRAME' => 40]],
        [35, 'Northgate Auto Parts', 'delivered', -20, ['FG-SHELF-180' => 45, 'FG-BIN-WALL' => 30]],
        [31, 'Riverside College', 'delivered', -14, ['FG-LOCK-6' => 18]],
        [28, 'Pine & Field Furniture', 'cancelled', -10, ['FG-BENCH-150' => 12]],
        [24, 'Kestrel Engineering', 'delivered', -8, ['FG-BENCH-200' => 14, 'FG-CAB-TOOL' => 16]],
        [19, 'Greenway Food Wholesale', 'delivered', -5, ['FG-SHELF-220' => 48, 'FG-CART-250' => 20]],
        [15, 'City Library Service', 'shipped', 2, ['FG-SHELF-180' => 60]],
        [11, 'Harbour Logistics', 'shipped', 3, ['FG-RACK-BEAM' => 110, 'FG-RACK-FRAME' => 36]],
        [8, 'Summit Outdoor Retail', 'processing', -1, ['FG-SHELF-220' => 40, 'FG-LOCK-3' => 12]],
        [6, 'Kestrel Engineering', 'processing', 5, ['FG-BENCH-200' => 15, 'FG-STEP-3' => 4]],
        [4, 'Northgate Auto Parts', 'confirmed', 9, ['FG-CAB-TOOL' => 10, 'FG-BIN-WALL' => 24]],
        [3, 'Riverside College', 'confirmed', 12, ['FG-LOCK-3' => 22, 'FG-BENCH-150' => 20]],
        [2, 'Greenway Food Wholesale', 'confirmed', 14, ['FG-CART-250' => 18]],
        [1, 'Summit Outdoor Retail', 'draft', 21, ['FG-SHELF-180' => 50, 'FG-SHELF-220' => 65]],
        [0, 'Pine & Field Furniture', 'draft', 25, ['FG-BENCH-150' => 10, 'FG-CART-250' => 6]],
    ];

    public function run(SaveDraftOrder $saveDraftOrder, TransitionOrder $transitionOrder): void
    {
        $manager = User::query()->where('email', 'manager@example.com')->firstOrFail();
        $operator = User::query()->where('email', 'operator@example.com')->firstOrFail();
        $customers = Customer::query()->pluck('id', 'name');
        $products = Product::query()->pluck('id', 'sku');
        $now = CarbonImmutable::now();
        $today = $now->startOfDay();

        foreach (self::ORDERS as [$daysAgo, $customer, $finalStatus, $dueInDays, $lines]) {
            Carbon::setTestNow($today->subDays($daysAgo)->setTime(9, 30)->min($now));

            $order = $saveDraftOrder->handle(new OrderData(
                customerId: $customers[$customer],
                lines: collect($lines)->map(fn (int $quantity, string $sku) => new OrderLineData($products[$sku], $quantity))->values()->all(),
                dueDate: $today->addDays($dueInDays),
            ), $operator);

            if ($finalStatus === 'cancelled') {
                $transitionOrder->handle($order, OrderStatus::Confirmed, $operator);
                Carbon::setTestNow(now()->addDay());
                $transitionOrder->handle($order, OrderStatus::Cancelled, $manager, 'Customer postponed the project');

                continue;
            }

            $steps = array_search($finalStatus, self::WORKFLOW, true);

            foreach ($steps === false ? [] : array_slice(self::WORKFLOW, 0, $steps + 1) as $step) {
                Carbon::setTestNow(now()->addHours(5));
                $transitionOrder->handle($order, OrderStatus::from($step), $operator);
            }
        }

        Carbon::setTestNow();
    }
}

<?php

namespace Tests\Feature\Orders;

use App\Actions\Orders\SaveDraftOrder;
use App\DataTransferObjects\OrderData;
use App\DataTransferObjects\OrderLineData;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderStateException;
use App\Exceptions\ProductUnavailableException;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaveDraftOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_draft_with_prices_copied_from_the_products(): void
    {
        $shelf = Product::factory()->create(['price_cents' => 12050]);
        $bench = Product::factory()->create(['price_cents' => 30000]);

        $order = $this->save([new OrderLineData($shelf->id, 3), new OrderLineData($bench->id, 1)]);

        $this->assertSame(OrderStatus::Draft, $order->status);
        $this->assertSame(66150, $order->total_cents);
        $this->assertSame([12050, 30000], $order->items()->orderBy('id')->pluck('unit_price_cents')->all());
        $this->assertDatabaseHas('order_status_changes', ['order_id' => $order->id, 'from_status' => null, 'to_status' => 'draft']);
    }

    public function test_later_price_changes_do_not_touch_the_order(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000]);
        $order = $this->save([new OrderLineData($product->id, 2)]);

        $product->update(['price_cents' => 9999]);

        $this->assertSame(2000, $order->refresh()->total_cents);
        $this->assertSame(1000, $order->items()->first()->unit_price_cents);
    }

    public function test_saving_a_draft_again_replaces_its_lines(): void
    {
        [$first, $second] = Product::factory()->count(2)->create(['price_cents' => 1000]);
        $order = $this->save([new OrderLineData($first->id, 2)]);

        $this->save([new OrderLineData($second->id, 5)], $order);

        $this->assertSame([$second->id], $order->items()->pluck('product_id')->all());
        $this->assertSame(5000, $order->refresh()->total_cents);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_status_changes', 1);
    }

    public function test_only_drafts_can_be_edited(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Confirmed]);

        $this->expectException(InvalidOrderStateException::class);

        $this->save([new OrderLineData(Product::factory()->create()->id, 1)], $order);
    }

    public function test_raw_materials_and_archived_products_cannot_be_ordered(): void
    {
        foreach ([Product::factory()->rawMaterial()->create(), Product::factory()->archived()->create()] as $product) {
            try {
                $this->save([new OrderLineData($product->id, 1)]);
                $this->fail("{$product->name} should not be available to order.");
            } catch (ProductUnavailableException) {
                $this->assertDatabaseCount('orders', 0);
            }
        }
    }

    /**
     * @param  array<int, OrderLineData>  $lines
     */
    private function save(array $lines, ?Order $order = null): Order
    {
        return $this->app->make(SaveDraftOrder::class)->handle(
            new OrderData(Customer::factory()->create()->id, $lines),
            User::factory()->create(),
            $order,
        );
    }
}

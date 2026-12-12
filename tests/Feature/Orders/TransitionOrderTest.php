<?php

namespace Tests\Feature\Orders;

use App\Actions\Orders\TransitionOrder;
use App\Enums\OrderStatus;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidOrderStateException;
use App\Exceptions\ProductUnavailableException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransitionOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->manager()->create();
    }

    public function test_an_order_reserves_stock_when_confirmed_and_deducts_it_when_shipped(): void
    {
        $product = Product::factory()->inStock(10)->create();
        $order = Order::factory()->withItem($product, 4)->create();

        $this->transition($order, OrderStatus::Confirmed);
        $this->assertStock($product, onHand: 10, reserved: 4);

        $this->transition($order, OrderStatus::Processing);
        $this->assertStock($product, onHand: 10, reserved: 4);

        $this->transition($order, OrderStatus::Shipped);
        $this->assertStock($product, onHand: 6, reserved: 0);

        $this->transition($order, OrderStatus::Delivered);
        $this->assertStock($product, onHand: 6, reserved: 0);

        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('stock_movements', [
            'order_id' => $order->id,
            'type' => 'shipment',
            'quantity' => -4,
            'balance_after' => 6,
        ]);
    }

    public function test_cancelling_a_confirmed_order_releases_its_stock(): void
    {
        $product = Product::factory()->inStock(10)->create();
        $order = Order::factory()->withItem($product, 4)->create();

        $this->transition($order, OrderStatus::Confirmed);
        $this->transition($order, OrderStatus::Cancelled, 'Customer changed their mind');

        $this->assertStock($product, onHand: 10, reserved: 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseHas('order_status_changes', [
            'order_id' => $order->id,
            'from_status' => 'confirmed',
            'to_status' => 'cancelled',
            'note' => 'Customer changed their mind',
        ]);
    }

    public function test_cancelling_a_draft_leaves_other_reservations_alone(): void
    {
        $product = Product::factory()->inStock(10, reserved: 6)->create();
        $order = Order::factory()->withItem($product, 4)->create();

        $this->transition($order, OrderStatus::Cancelled);

        $this->assertStock($product, onHand: 10, reserved: 6);
    }

    public function test_confirming_is_all_or_nothing(): void
    {
        $plenty = Product::factory()->inStock(100)->create();
        $scarce = Product::factory()->inStock(1)->create();
        $order = Order::factory()->withItem($plenty, 5)->withItem($scarce, 2)->create();

        try {
            $this->transition($order, OrderStatus::Confirmed);
            $this->fail('The order should not be confirmed without enough stock.');
        } catch (InsufficientStockException) {
            $this->assertSame(OrderStatus::Draft, $order->refresh()->status);
            $this->assertStock($plenty, onHand: 100, reserved: 0);
            $this->assertDatabaseCount('order_status_changes', 0);
        }
    }

    public function test_the_same_stock_cannot_be_promised_twice(): void
    {
        $product = Product::factory()->inStock(5)->create();
        $first = Order::factory()->withItem($product, 4)->create();
        $second = Order::factory()->withItem($product, 2)->create();

        $this->transition($first, OrderStatus::Confirmed);

        $this->expectException(InsufficientStockException::class);

        $this->transition($second, OrderStatus::Confirmed);
    }

    public function test_a_stale_page_cannot_ship_an_order_twice(): void
    {
        $product = Product::factory()->inStock(10)->create();
        $order = Order::factory()->withItem($product, 4)->create();
        $this->transition($order, OrderStatus::Confirmed);
        $this->transition($order, OrderStatus::Processing);

        $stale = Order::query()->findOrFail($order->id);
        $this->transition($order, OrderStatus::Shipped);

        try {
            $this->transition($stale, OrderStatus::Shipped);
            $this->fail('A shipped order should not ship again.');
        } catch (InvalidOrderStateException) {
            $this->assertStock($product, onHand: 6, reserved: 0);
        }
    }

    public function test_an_order_without_products_cannot_be_confirmed(): void
    {
        $this->expectException(InvalidOrderStateException::class);

        $this->transition(Order::factory()->create(), OrderStatus::Confirmed);
    }

    public function test_an_order_with_an_archived_product_cannot_be_confirmed(): void
    {
        $order = Order::factory()->withItem(Product::factory()->archived()->inStock(10)->create(), 1)->create();

        $this->expectException(ProductUnavailableException::class);

        $this->transition($order, OrderStatus::Confirmed);
    }

    private function transition(Order $order, OrderStatus $to, ?string $note = null): void
    {
        $this->app->make(TransitionOrder::class)->handle($order, $to, $this->user, $note);
    }

    private function assertStock(Product $product, int $onHand, int $reserved): void
    {
        $product->refresh();

        $this->assertSame([$onHand, $reserved], [$product->quantity_on_hand, $product->quantity_reserved]);
    }
}

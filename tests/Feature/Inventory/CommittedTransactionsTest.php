<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\RecordStockMovement;
use App\Actions\Orders\TransitionOrder;
use App\DataTransferObjects\StockMovementData;
use App\Enums\MovementType;
use App\Enums\OrderStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * RefreshDatabase wraps each test in a transaction that never commits, which hides
 * after-commit behaviour and row locks. These tests commit for real, so they are slower.
 */
class CommittedTransactionsTest extends TestCase
{
    use DatabaseMigrations;

    public function test_managers_hear_about_low_stock_only_if_the_change_is_committed(): void
    {
        $manager = User::factory()->manager()->create();
        $plenty = Product::factory()->inStock(20)->create(['reorder_level' => 10]);
        $scarce = Product::factory()->inStock(1)->create();

        // Reserving the first product opens an alert, then the second one fails the whole order.
        $order = Order::factory()->withItem($plenty, 15)->withItem($scarce, 2)->create();

        try {
            $this->app->make(TransitionOrder::class)->handle($order, OrderStatus::Confirmed, $manager);
            $this->fail('The order should not be confirmed without enough stock.');
        } catch (InsufficientStockException) {
            $this->assertSame(0, $manager->notifications()->count());
            $this->assertSame(0, $plenty->refresh()->quantity_reserved);
            $this->assertDatabaseCount('low_stock_alerts', 0);
        }

        $order = Order::factory()->withItem($plenty, 15)->create();
        $this->app->make(TransitionOrder::class)->handle($order, OrderStatus::Confirmed, $manager);

        $this->assertSame(1, $manager->notifications()->count());
        $this->assertSame($plenty->sku, $manager->notifications()->first()->data['sku']);
    }

    public function test_a_stock_change_waits_for_another_transaction_using_the_same_product(): void
    {
        $product = Product::factory()->inStock(10)->create();
        $user = User::factory()->create();

        config(['database.connections.other_user' => config('database.connections.mysql')]);
        $otherUser = DB::connection('other_user');
        $otherUser->beginTransaction();
        $otherUser->table('products')->where('id', $product->id)->lockForUpdate()->first();

        DB::statement('SET SESSION innodb_lock_wait_timeout = 1');

        try {
            $this->app->make(RecordStockMovement::class)->handle(
                new StockMovementData($product, MovementType::Scrap, 1, $user),
            );
            $this->fail('The movement should have waited for the row lock.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('Lock wait timeout', $exception->getMessage());
        } finally {
            $otherUser->rollBack();
            DB::purge('other_user');
        }

        $this->assertSame(10, $product->refresh()->quantity_on_hand);
    }
}

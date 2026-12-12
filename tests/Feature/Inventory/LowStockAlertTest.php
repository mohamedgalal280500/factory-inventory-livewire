<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\ArchiveProduct;
use App\Actions\Inventory\RecordStockMovement;
use App\Actions\Inventory\ReserveStock;
use App\Actions\Inventory\RestoreProduct;
use App\DataTransferObjects\StockMovementData;
use App\Enums\MovementType;
use App\Exceptions\ProductUnavailableException;
use App\Models\LowStockAlert;
use App\Models\Product;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LowStockAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_an_alert_opens_when_stock_reaches_the_reorder_level(): void
    {
        $manager = User::factory()->manager()->create();
        $operator = User::factory()->create();
        $product = Product::factory()->inStock(12)->create(['reorder_level' => 10]);

        $this->move($product, MovementType::Scrap, 1);
        $this->assertNull($product->openLowStockAlert()->first());

        $this->move($product, MovementType::Scrap, 1);

        $alert = $product->openLowStockAlert()->firstOrFail();
        $this->assertSame(10, $alert->available_quantity);
        $this->assertSame(10, $alert->reorder_level);
        Notification::assertSentTo($manager, LowStockNotification::class);
        Notification::assertNotSentTo($operator, LowStockNotification::class);
    }

    public function test_reserving_stock_counts_as_using_it(): void
    {
        $product = Product::factory()->inStock(20)->create(['reorder_level' => 10]);

        $this->app->make(ReserveStock::class)->handle($product, 10);

        $this->assertSame(20, $product->refresh()->quantity_on_hand);
        $this->assertNotNull($product->openLowStockAlert);
    }

    public function test_only_one_alert_and_one_notification_while_stock_stays_low(): void
    {
        $manager = User::factory()->manager()->create();
        $product = Product::factory()->inStock(11)->create(['reorder_level' => 10]);

        $this->move($product, MovementType::Scrap, 1);
        $this->move($product, MovementType::Scrap, 1);
        $this->move($product, MovementType::Scrap, 1);

        $this->assertSame(1, LowStockAlert::query()->count());
        Notification::assertSentToTimes($manager, LowStockNotification::class, 1);
    }

    public function test_the_alert_resolves_when_stock_recovers_and_can_open_again(): void
    {
        $product = Product::factory()->inStock(11)->create(['reorder_level' => 10]);

        $this->move($product, MovementType::Scrap, 1);
        $this->move($product, MovementType::Receipt, 50);
        $this->assertSame(0, LowStockAlert::query()->open()->count());

        $this->move($product, MovementType::Scrap, 50);

        $this->assertSame(1, LowStockAlert::query()->open()->count());
        $this->assertSame(2, LowStockAlert::query()->count());
    }

    public function test_archiving_resolves_the_alert_and_restoring_opens_a_new_one(): void
    {
        $product = Product::factory()->inStock(6)->create(['reorder_level' => 5]);
        $this->move($product, MovementType::Scrap, 1);

        $this->app->make(ArchiveProduct::class)->handle($product);
        $this->assertSame(0, LowStockAlert::query()->open()->count());

        $this->app->make(RestoreProduct::class)->handle($product);
        $this->assertSame(1, LowStockAlert::query()->open()->count());
    }

    public function test_a_product_reserved_for_orders_cannot_be_archived(): void
    {
        $product = Product::factory()->inStock(5, reserved: 1)->create();

        $this->expectException(ProductUnavailableException::class);

        $this->app->make(ArchiveProduct::class)->handle($product);
    }

    private function move(Product $product, MovementType $type, int $quantity): void
    {
        $this->app->make(RecordStockMovement::class)->handle(
            new StockMovementData($product, $type, $quantity, User::factory()->create()),
        );
    }
}

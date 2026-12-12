<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\RecordStockMovement;
use App\DataTransferObjects\StockMovementData;
use App\Enums\MovementType;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\ProductUnavailableException;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class RecordStockMovementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_receipt_adds_stock_and_is_written_to_the_ledger(): void
    {
        $product = Product::factory()->inStock(10)->create();
        $user = User::factory()->create();

        $this->app->make(RecordStockMovement::class)->handle(
            new StockMovementData($product, MovementType::Receipt, 25, $user, 'PO-1001'),
        );

        $this->assertSame(35, $product->refresh()->quantity_on_hand);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => 'receipt',
            'quantity' => 25,
            'balance_after' => 35,
            'reason' => 'PO-1001',
        ]);
    }

    public function test_scrap_removes_stock(): void
    {
        $product = Product::factory()->inStock(10)->create();

        $movement = $this->record($product, MovementType::Scrap, 4);

        $this->assertSame(-4, $movement->quantity);
        $this->assertSame(6, $product->refresh()->quantity_on_hand);
    }

    public function test_an_adjustment_works_in_both_directions(): void
    {
        $product = Product::factory()->inStock(10)->create();

        $this->record($product, MovementType::Adjustment, -3);
        $this->record($product, MovementType::Adjustment, 5);

        $this->assertSame(12, $product->refresh()->quantity_on_hand);
    }

    public function test_stock_cannot_go_below_zero(): void
    {
        $product = Product::factory()->inStock(3)->create();

        try {
            $this->record($product, MovementType::Scrap, 4);
            $this->fail('Scrapping more than the stock on hand should be refused.');
        } catch (InsufficientStockException) {
            $this->assertSame(3, $product->refresh()->quantity_on_hand);
            $this->assertDatabaseCount('stock_movements', 0);
        }
    }

    public function test_stock_reserved_for_orders_cannot_be_removed(): void
    {
        $product = Product::factory()->inStock(10, reserved: 8)->create();

        $this->record($product, MovementType::Scrap, 2);

        $this->expectException(InsufficientStockException::class);
        $this->expectExceptionMessage('1 requested, 0 available. 8 reserved for orders.');

        $this->record($product, MovementType::Scrap, 1);
    }

    public function test_archived_products_are_frozen(): void
    {
        $this->expectException(ProductUnavailableException::class);

        $this->record(Product::factory()->archived()->create(), MovementType::Receipt, 1);
    }

    /**
     * @dataProvider invalidQuantities
     */
    public function test_meaningless_quantities_are_rejected(MovementType $type, int $quantity): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->record(Product::factory()->inStock(10)->create(), $type, $quantity);
    }

    /**
     * @return array<string, array{MovementType, int}>
     */
    public function invalidQuantities(): array
    {
        return [
            'zero' => [MovementType::Adjustment, 0],
            'negative receipt' => [MovementType::Receipt, -1],
            'negative scrap' => [MovementType::Scrap, -1],
        ];
    }

    public function test_ledger_entries_cannot_be_edited(): void
    {
        $movement = $this->record(Product::factory()->create(), MovementType::Receipt, 5);

        $this->expectException(LogicException::class);

        $movement->update(['quantity' => 500]);
    }

    public function test_ledger_entries_cannot_be_deleted(): void
    {
        $movement = $this->record(Product::factory()->create(), MovementType::Receipt, 5);

        $this->expectException(LogicException::class);

        $movement->delete();
    }

    public function test_the_database_itself_refuses_to_reserve_more_than_is_in_stock(): void
    {
        $this->expectException(QueryException::class);

        Product::factory()->inStock(5, reserved: 6)->create();
    }

    private function record(Product $product, MovementType $type, int $quantity): StockMovement
    {
        return $this->app->make(RecordStockMovement::class)->handle(
            new StockMovementData($product, $type, $quantity, User::factory()->create()),
        );
    }
}

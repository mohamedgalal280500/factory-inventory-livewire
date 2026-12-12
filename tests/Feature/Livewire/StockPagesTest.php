<?php

namespace Tests\Feature\Livewire;

use App\Enums\MovementType;
use App\Http\Livewire\Stock\MovementIndex;
use App\Http\Livewire\Stock\RecordMovementForm;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StockPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_operator_can_record_a_receipt(): void
    {
        $this->actingAs($operator = User::factory()->create());
        $product = Product::factory()->inStock(5)->create();

        Livewire::test(RecordMovementForm::class, ['product' => $product])
            ->set('quantity', '20')
            ->set('reason', 'PO-77')
            ->call('save')
            ->assertHasNoErrors()
            ->assertEmitted('stockChanged')
            ->assertSet('quantity', '');

        $this->assertSame(25, $product->refresh()->quantity_on_hand);
        $this->assertDatabaseHas('stock_movements', ['user_id' => $operator->id, 'quantity' => 20, 'reason' => 'PO-77']);
    }

    public function test_only_managers_can_adjust_stock(): void
    {
        $product = Product::factory()->inStock(5)->create();

        $this->actingAs(User::factory()->create());
        Livewire::test(RecordMovementForm::class, ['product' => $product])
            ->assertDontSee('Adjustment')
            ->set('type', 'adjustment')->set('quantity', '-1')->set('reason', 'Recount')
            ->call('save')
            ->assertForbidden();
        $this->assertSame(5, $product->refresh()->quantity_on_hand);

        $this->actingAs(User::factory()->manager()->create());
        Livewire::test(RecordMovementForm::class, ['product' => $product])
            ->assertSee('Adjustment')
            ->set('type', 'adjustment')->set('quantity', '-1')->set('reason', 'Recount')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame(4, $product->refresh()->quantity_on_hand);
    }

    public function test_nobody_can_record_a_shipment_by_hand(): void
    {
        $this->actingAs(User::factory()->manager()->create());
        $product = Product::factory()->inStock(5, reserved: 5)->create();

        Livewire::test(RecordMovementForm::class, ['product' => $product])
            ->assertDontSee('Shipment')
            ->set('type', MovementType::Shipment->value)->set('quantity', '5')->set('reason', 'Sneaky')
            ->call('save')
            ->assertForbidden();
    }

    public function test_movement_input_is_validated(): void
    {
        $this->actingAs(User::factory()->manager()->create());

        Livewire::test(RecordMovementForm::class, ['product' => Product::factory()->inStock(5)->create()])
            ->set('quantity', '-5')->call('save')->assertHasErrors(['quantity' => 'between'])
            ->set('quantity', '1.5')->call('save')->assertHasErrors(['quantity' => 'integer'])
            ->set('type', 'scrap')->set('quantity', '1')->call('save')->assertHasErrors(['reason' => 'required'])
            ->set('type', 'adjustment')->set('quantity', '0')->set('reason', 'Recount')->call('save')->assertHasErrors(['quantity' => 'not_in'])
            ->set('type', 'theft')->call('save')->assertHasErrors('type');
    }

    public function test_the_reason_is_shown_when_there_is_not_enough_stock(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->inStock(2)->create(['name' => 'Shelf', 'sku' => 'FG-1']);

        Livewire::test(RecordMovementForm::class, ['product' => $product])
            ->set('type', 'scrap')->set('quantity', '3')->set('reason', 'Damaged')
            ->call('save')
            ->assertDispatchedBrowserEvent('banner-message', [
                'style' => 'danger',
                'message' => 'Not enough Shelf (FG-1): 3 requested, 2 available.',
            ])
            ->assertSet('quantity', '3');
    }

    public function test_the_ledger_shows_everything_or_a_single_product(): void
    {
        $this->actingAs(User::factory()->create());
        [$shelf, $bench] = [Product::factory()->create(['name' => 'Shelf']), Product::factory()->create(['name' => 'Bench'])];
        foreach ([[$shelf, 'PO-SHELF'], [$bench, 'PO-BENCH']] as [$product, $reference]) {
            Livewire::test(RecordMovementForm::class, ['product' => $product])
                ->set('quantity', '10')->set('reason', $reference)->call('save');
        }

        Livewire::test(MovementIndex::class)
            ->assertSee(['PO-SHELF', 'PO-BENCH'])
            ->set('search', 'shelf')->assertSee('PO-SHELF')->assertDontSee('PO-BENCH')
            ->set('search', '')->set('type', 'scrap')->assertSee('No stock movements yet.');

        Livewire::test(MovementIndex::class, ['product' => $bench])
            ->assertSee('PO-BENCH')
            ->assertDontSee('PO-SHELF');
    }
}

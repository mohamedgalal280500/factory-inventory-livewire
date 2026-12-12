<?php

namespace Tests\Feature\Livewire;

use App\Enums\OrderStatus;
use App\Http\Livewire\Orders\OrderForm;
use App\Http\Livewire\Orders\OrderIndex;
use App\Http\Livewire\Orders\OrderShow;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_an_order_with_several_products(): void
    {
        $this->actingAs($user = User::factory()->create());
        $customer = Customer::factory()->create();
        $shelf = Product::factory()->inStock(50)->create(['price_cents' => 12050]);
        $bench = Product::factory()->inStock(50)->create(['price_cents' => 30000]);

        Livewire::test(OrderForm::class)
            ->set('customerId', (string) $customer->id)
            ->set('dueDate', '2030-01-31')
            ->set('lines.0.product_id', (string) $shelf->id)
            ->set('lines.0.quantity', '3')
            ->assertSee('$361.50')
            ->call('addLine')
            ->set('lines.1.product_id', (string) $bench->id)
            ->assertSee('$661.50')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('orders.show', Order::query()->firstOrFail()));

        $order = Order::query()->firstOrFail();
        $this->assertSame(66150, $order->total_cents);
        $this->assertSame($user->id, $order->created_by);
        $this->assertSame('2030-01-31', $order->due_date->toDateString());
        $this->assertCount(2, $order->items);
    }

    public function test_order_input_is_validated(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create();
        $rawMaterial = Product::factory()->rawMaterial()->create();

        Livewire::test(OrderForm::class)
            ->set('dueDate', 'next week')
            ->set('lines', [
                ['product_id' => (string) $product->id, 'quantity' => '0'],
                ['product_id' => (string) $product->id, 'quantity' => '1'],
                ['product_id' => (string) $rawMaterial->id, 'quantity' => '1'],
            ])
            ->call('save')
            ->assertHasErrors([
                'customerId' => 'required',
                'dueDate' => 'date_format',
                'lines.0.quantity' => 'between',
                'lines.1.product_id' => 'distinct',
                'lines.2.product_id' => 'exists',
            ])
            ->set('lines', [])
            ->call('save')
            ->assertHasErrors(['lines' => 'required']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_an_absurd_quantity_is_rejected_without_breaking_the_price_preview(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create();

        Livewire::test(OrderForm::class)
            ->set('lines.0.product_id', (string) $product->id)
            ->set('lines.0.quantity', str_repeat('9', 30))
            ->call('save')
            ->assertHasErrors(['lines.0.quantity']);
    }

    public function test_a_draft_can_be_edited_and_lines_removed(): void
    {
        $this->actingAs(User::factory()->create());
        [$first, $second] = Product::factory()->count(2)->create();
        $order = Order::factory()->withItem($first, 2)->withItem($second, 4)->create();

        Livewire::test(OrderForm::class, ['order' => $order])
            ->assertSet('customerId', (string) $order->customer_id)
            ->assertCount('lines', 2)
            ->call('removeLine', 0)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([$second->id], $order->items()->pluck('product_id')->all());
    }

    public function test_a_confirmed_order_can_no_longer_be_edited(): void
    {
        $order = Order::factory()->withItem(Product::factory()->create(), 1)->create(['status' => OrderStatus::Confirmed]);

        $this->actingAs(User::factory()->manager()->create())
            ->get("/orders/{$order->id}/edit")
            ->assertForbidden();
    }

    public function test_an_edit_page_left_open_cannot_change_an_order_confirmed_meanwhile(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create();
        $order = Order::factory()->withItem($product, 1)->create();

        $page = Livewire::test(OrderForm::class, ['order' => $order])->set('lines.0.quantity', '9');
        $order->update(['status' => OrderStatus::Confirmed]);

        $page->call('save')->assertDispatchedBrowserEvent('banner-message');
        $this->assertSame(1, $order->items()->first()->quantity);
    }

    public function test_an_operator_can_take_an_order_from_draft_to_delivered(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->inStock(10)->create();
        $order = Order::factory()->withItem($product, 4)->create();

        Livewire::test(OrderShow::class, ['order' => $order])
            ->call('moveTo', 'confirmed')->assertSee('Start processing')
            ->call('moveTo', 'processing')->assertSee('Mark as shipped')
            ->call('moveTo', 'shipped')->assertSee('Mark as delivered')
            ->call('moveTo', 'delivered')->assertDontSee('Mark as');

        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
        $this->assertSame(6, $product->refresh()->quantity_on_hand);
        $this->assertCount(4, $order->statusChanges);
    }

    public function test_the_reason_is_shown_when_an_order_cannot_be_confirmed(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->inStock(1)->create(['name' => 'Shelf', 'sku' => 'FG-1']);
        $order = Order::factory()->withItem($product, 4)->create();

        Livewire::test(OrderShow::class, ['order' => $order])
            ->call('moveTo', 'confirmed')
            ->assertDispatchedBrowserEvent('banner-message', [
                'style' => 'danger',
                'message' => 'Not enough Shelf (FG-1): 4 requested, 1 available.',
            ])
            ->assertSee('Confirm order');
    }

    public function test_steps_cannot_be_skipped(): void
    {
        $this->actingAs(User::factory()->manager()->create());
        $order = Order::factory()->withItem(Product::factory()->inStock(5)->create(), 1)->create();

        Livewire::test(OrderShow::class, ['order' => $order])
            ->call('moveTo', 'shipped')
            ->assertDispatchedBrowserEvent('banner-message');

        $this->assertSame(OrderStatus::Draft, $order->refresh()->status);
    }

    public function test_cancelling_needs_a_reason_and_cannot_go_through_the_normal_buttons(): void
    {
        $this->actingAs(User::factory()->manager()->create());
        $order = Order::factory()->create();

        Livewire::test(OrderShow::class, ['order' => $order])->call('moveTo', 'cancelled')->assertNotFound();

        Livewire::test(OrderShow::class, ['order' => $order])
            ->call('cancel')
            ->assertHasErrors(['cancellationReason' => 'required'])
            ->set('cancellationReason', 'Duplicate order')
            ->call('cancel')
            ->assertHasNoErrors()
            ->assertSee('Duplicate order');

        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
    }

    public function test_operators_can_cancel_drafts_but_not_confirmed_orders(): void
    {
        $this->actingAs(User::factory()->create());
        $draft = Order::factory()->create();
        $confirmed = Order::factory()->create(['status' => OrderStatus::Confirmed]);

        Livewire::test(OrderShow::class, ['order' => $draft])
            ->set('cancellationReason', 'Typo')->call('cancel')->assertHasNoErrors();
        $this->assertSame(OrderStatus::Cancelled, $draft->refresh()->status);

        Livewire::test(OrderShow::class, ['order' => $confirmed])
            ->set('cancellationReason', 'Because')->call('cancel')->assertForbidden();
        $this->assertSame(OrderStatus::Confirmed, $confirmed->refresh()->status);
    }

    public function test_orders_can_be_found_by_number_customer_and_status(): void
    {
        $this->actingAs(User::factory()->create());
        $acme = Order::factory()->for(Customer::factory()->state(['name' => 'Acme Storage']))->create();
        $nord = Order::factory()->for(Customer::factory()->state(['name' => 'Nordic Retail']))->create(['status' => OrderStatus::Shipped]);

        Livewire::test(OrderIndex::class)
            ->assertSee(['Acme Storage', 'Nordic Retail'])
            ->set('search', $acme->number)->assertSee('Acme Storage')->assertDontSee('Nordic Retail')
            ->set('search', (string) $nord->id)->assertSee('Nordic Retail')->assertDontSee('Acme Storage')
            ->set('search', 'acme')->assertSee('Acme Storage')->assertDontSee('Nordic Retail')
            ->set('search', '')->set('status', 'shipped')->assertSee('Nordic Retail')->assertDontSee('Acme Storage')
            ->set('status', 'lost')->assertSee(['Acme Storage', 'Nordic Retail']);
    }

    public function test_overdue_is_only_flagged_until_the_order_ships(): void
    {
        $this->assertTrue(Order::factory()->make(['due_date' => today()->subDay()])->isOverdue());
        $this->assertFalse(Order::factory()->make(['due_date' => today()])->isOverdue());
        $this->assertFalse(Order::factory()->make(['due_date' => null])->isOverdue());
        $this->assertFalse(Order::factory()->make(['due_date' => today()->subDay(), 'status' => OrderStatus::Shipped])->isOverdue());
    }
}

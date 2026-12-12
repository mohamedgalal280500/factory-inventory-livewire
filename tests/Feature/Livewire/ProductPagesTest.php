<?php

namespace Tests\Feature\Livewire;

use App\Enums\ProductType;
use App\Http\Livewire\Products\ProductForm;
use App\Http\Livewire\Products\ProductIndex;
use App\Http\Livewire\Products\ProductShow;
use App\Models\LowStockAlert;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_manager_can_create_a_product(): void
    {
        $this->actingAs(User::factory()->manager()->create());

        Livewire::test(ProductForm::class)
            ->set('sku', ' fg-rack-01 ')
            ->set('name', 'Pallet rack')
            ->set('price', '149.95')
            ->set('reorderLevel', '10')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('products.show', Product::query()->firstOrFail()));

        $this->assertDatabaseHas('products', [
            'sku' => 'FG-RACK-01',
            'type' => 'finished_good',
            'price_cents' => 14995,
            'reorder_level' => 10,
            'quantity_on_hand' => 0,
        ]);
        // Having no stock yet is normal for a new product, so nobody is alerted.
        $this->assertDatabaseCount('low_stock_alerts', 0);
    }

    public function test_product_input_is_validated(): void
    {
        $this->actingAs(User::factory()->manager()->create());
        Product::factory()->create(['sku' => 'FG-TAKEN']);

        Livewire::test(ProductForm::class)
            ->set('sku', 'fg-taken')
            ->set('price', '12.345')
            ->set('type', 'spaceship')
            ->set('reorderLevel', '-1')
            ->call('save')
            ->assertHasErrors(['sku' => 'unique', 'name' => 'required', 'price' => 'regex', 'type', 'reorderLevel' => 'between']);
    }

    public function test_editing_keeps_the_sku_and_re_evaluates_the_low_stock_alert(): void
    {
        $this->actingAs(User::factory()->manager()->create());
        $product = Product::factory()->inStock(20)->create(['sku' => 'FG-1', 'reorder_level' => 5]);

        Livewire::test(ProductForm::class, ['product' => $product])
            ->assertSet('sku', 'FG-1')
            ->set('reorderLevel', '25')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(20, $product->refresh()->quantity_on_hand);
        $this->assertNotNull($product->openLowStockAlert);
    }

    public function test_operators_can_look_but_not_change_products(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create();

        $this->get('/products/create')->assertForbidden();
        $this->get("/products/{$product->id}/edit")->assertForbidden();
        $this->get('/products')->assertOk()->assertDontSee('New product');

        Livewire::test(ProductShow::class, ['product' => $product])
            ->assertDontSee('Archive')
            ->call('archive')
            ->assertForbidden();
    }

    public function test_a_manager_can_archive_and_restore_a_product(): void
    {
        $this->actingAs(User::factory()->manager()->create());
        $product = Product::factory()->inStock(5)->create();

        $page = Livewire::test(ProductShow::class, ['product' => $product])->call('archive')->assertDontSee('Record movement');
        $this->assertTrue($product->refresh()->isArchived());

        $page->call('restore')->assertSee('Record movement');
        $this->assertFalse($product->refresh()->isArchived());
    }

    public function test_the_reason_is_shown_when_a_product_cannot_be_archived(): void
    {
        $this->actingAs(User::factory()->manager()->create());
        $product = Product::factory()->inStock(5, reserved: 1)->create();

        Livewire::test(ProductShow::class, ['product' => $product])
            ->call('archive')
            ->assertDispatchedBrowserEvent('banner-message', [
                'style' => 'danger',
                'message' => "{$product->name} ({$product->sku}) is reserved for open orders and cannot be archived yet.",
            ]);

        $this->assertFalse($product->refresh()->isArchived());
    }

    public function test_the_product_list_can_be_filtered(): void
    {
        $this->actingAs(User::factory()->create());
        Product::factory()->create(['name' => 'Blue locker', 'sku' => 'FG-LOCK']);
        Product::factory()->rawMaterial()->create(['name' => 'Steel sheet']);
        Product::factory()->archived()->create(['name' => 'Old bench']);
        $low = Product::factory()->create(['name' => 'Scarce shelf']);
        LowStockAlert::query()->forceCreate(['product_id' => $low->id, 'available_quantity' => 0, 'reorder_level' => 0]);

        Livewire::test(ProductIndex::class)
            ->assertSee(['Blue locker', 'Steel sheet', 'Scarce shelf'])
            ->assertDontSee('Old bench')
            ->set('search', 'lock')->assertSee('Blue locker')->assertDontSee('Steel sheet')
            // A wildcard is searched for literally, not treated as "match everything".
            ->set('search', '%')->assertDontSee('Blue locker')
            ->set('search', '')
            ->set('type', ProductType::RawMaterial->value)->assertSee('Steel sheet')->assertDontSee('Blue locker')
            ->set('type', '')
            ->set('status', 'low')->assertSee('Scarce shelf')->assertDontSee('Blue locker')
            ->set('status', 'archived')->assertSee('Old bench')->assertDontSee('Blue locker');
    }

    public function test_the_product_list_can_be_sorted(): void
    {
        $this->actingAs(User::factory()->create());
        Product::factory()->create(['name' => 'Alpha', 'price_cents' => 900]);
        Product::factory()->create(['name' => 'Beta', 'price_cents' => 100]);

        Livewire::test(ProductIndex::class)
            ->assertSeeInOrder(['Alpha', 'Beta'])
            ->call('sortBy', 'price_cents')->assertSeeInOrder(['Beta', 'Alpha'])
            ->call('sortBy', 'price_cents')->assertSeeInOrder(['Alpha', 'Beta']);
    }

    public function test_unknown_filters_in_the_url_fall_back_to_the_defaults(): void
    {
        Product::factory()->create(['name' => 'Alpha']);

        $this->actingAs(User::factory()->create())
            ->get('/products?sort=password&direction=sideways&type=nope&status=nope')
            ->assertOk()
            ->assertSee('Alpha');
    }
}

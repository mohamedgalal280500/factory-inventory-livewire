<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @dataProvider pages
     */
    public function test_pages_render_for_staff_and_send_guests_to_the_login_page(string $url, string $heading): void
    {
        $product = Product::factory()->inStock(5)->create(['id' => 1, 'name' => 'Pallet rack']);
        Order::factory()->withItem($product, 1)->create(['id' => 1]);

        $this->get($url)->assertRedirect('/login');

        $this->actingAs(User::factory()->manager()->create())
            ->get($url)
            ->assertOk()
            ->assertSee($heading);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public function pages(): array
    {
        return [
            'dashboard' => ['/dashboard', 'Stock value at list price'],
            'products' => ['/products', 'Pallet rack'],
            'new product' => ['/products/create', 'Save product'],
            'product' => ['/products/1', 'Record movement'],
            'edit product' => ['/products/1/edit', 'Edit Pallet rack'],
            'stock movements' => ['/stock-movements', 'No stock movements yet.'],
            'orders' => ['/orders', 'SO-000001'],
            'new order' => ['/orders/create', 'Save draft'],
            'order' => ['/orders/1', 'Confirm order'],
            'edit order' => ['/orders/1/edit', 'Edit SO-000001'],
            'customers' => ['/customers', 'New customer'],
            'profile' => ['/user/profile', 'Profile Information'],
        ];
    }

    public function test_there_is_no_public_registration(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }
}

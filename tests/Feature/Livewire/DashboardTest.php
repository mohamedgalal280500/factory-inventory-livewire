<?php

namespace Tests\Feature\Livewire;

use App\Actions\Inventory\RecordStockMovement;
use App\DataTransferObjects\StockMovementData;
use App\Enums\MovementType;
use App\Enums\OrderStatus;
use App\Http\Livewire\Dashboard;
use App\Http\Livewire\NotificationBell;
use App\Models\LowStockAlert;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_summarises_orders_and_stock(): void
    {
        $this->actingAs($user = User::factory()->create());
        $low = Product::factory()->inStock(12)->create(['name' => 'Scarce shelf', 'price_cents' => 1000, 'reorder_level' => 10]);
        Product::factory()->inStock(3)->create(['price_cents' => 50]);
        $this->app->make(RecordStockMovement::class)->handle(new StockMovementData($low, MovementType::Scrap, 2, $user));
        Order::factory()->count(3)->create(['status' => OrderStatus::Processing]);

        Livewire::test(Dashboard::class)
            ->assertSee('$101.50')
            ->assertSee('Low stock (1)')
            ->assertSeeInOrder(['Scarce shelf', '10 pcs'])
            ->assertViewHas('orderCounts', fn ($counts): bool => $counts->all() === ['processing' => 3]);
    }

    public function test_the_bell_lists_unread_alerts_until_they_are_marked_as_read(): void
    {
        $this->actingAs($manager = User::factory()->manager()->create());
        $product = Product::factory()->create(['name' => 'Scarce shelf']);
        $alert = LowStockAlert::query()->forceCreate(['product_id' => $product->id, 'available_quantity' => 7, 'reorder_level' => 10]);
        $manager->notifyNow(new LowStockNotification($alert));

        Livewire::test(NotificationBell::class)
            ->assertSee(['Scarce shelf', '7 pcs available'])
            ->call('markAllAsRead')
            ->assertDontSee('Scarce shelf')
            ->assertSee('No new alerts.');
    }

    public function test_the_email_names_the_product_and_links_to_it(): void
    {
        $product = Product::factory()->create(['name' => 'Scarce shelf', 'sku' => 'FG-1']);
        $alert = LowStockAlert::query()->forceCreate(['product_id' => $product->id, 'available_quantity' => 7, 'reorder_level' => 10]);

        $mail = (new LowStockNotification($alert))->toMail();

        $this->assertSame('Low stock: Scarce shelf', $mail->subject);
        $this->assertSame(route('products.show', $product), $mail->actionUrl);
        $this->assertStringContainsString('down to 7 pcs available', $mail->introLines[0]);
    }
}

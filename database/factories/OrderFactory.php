<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'created_by' => User::factory(),
            'status' => OrderStatus::Draft,
            'total_cents' => 0,
        ];
    }

    public function withItem(Product $product, int $quantity): static
    {
        return $this->afterCreating(function (Order $order) use ($product, $quantity): void {
            $order->items()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price_cents' => $product->price_cents,
            ]);
            $order->increment('total_cents', $quantity * $product->price_cents);
        });
    }
}

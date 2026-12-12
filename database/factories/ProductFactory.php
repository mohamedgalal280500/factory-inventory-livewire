<?php

namespace Database\Factories;

use App\Enums\ProductType;
use App\Enums\UnitOfMeasure;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'sku' => $this->faker->unique()->bothify('FG-####??'),
            'name' => ucfirst($this->faker->words(3, true)),
            'description' => $this->faker->sentence(),
            'type' => ProductType::FinishedGood,
            'unit' => UnitOfMeasure::Piece,
            'price_cents' => $this->faker->numberBetween(500, 50000),
            'reorder_level' => 0,
        ];
    }

    public function rawMaterial(): static
    {
        return $this->state(['type' => ProductType::RawMaterial, 'unit' => UnitOfMeasure::Kilogram]);
    }

    public function archived(): static
    {
        return $this->state(['archived_at' => now()]);
    }

    /**
     * Opening stock without a ledger entry, for tests that only need a starting quantity.
     */
    public function inStock(int $onHand, int $reserved = 0): static
    {
        return $this->state(['quantity_on_hand' => $onHand, 'quantity_reserved' => $reserved]);
    }
}

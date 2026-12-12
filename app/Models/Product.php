<?php

namespace App\Models;

use App\Enums\ProductType;
use App\Enums\UnitOfMeasure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Stock quantities are deliberately not fillable: they only change through
 * the actions in App\Actions\Inventory, which lock the row first.
 */
class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'sku',
        'name',
        'description',
        'type',
        'unit',
        'price_cents',
        'reorder_level',
    ];

    protected $attributes = [
        'quantity_on_hand' => 0,
        'quantity_reserved' => 0,
        'reorder_level' => 0,
    ];

    protected $casts = [
        'type' => ProductType::class,
        'unit' => UnitOfMeasure::class,
        'price_cents' => 'integer',
        'quantity_on_hand' => 'integer',
        'quantity_reserved' => 'integer',
        'reorder_level' => 'integer',
        'archived_at' => 'datetime',
    ];

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function lowStockAlerts(): HasMany
    {
        return $this->hasMany(LowStockAlert::class);
    }

    public function openLowStockAlert(): HasOne
    {
        return $this->hasOne(LowStockAlert::class)->whereNull('resolved_at');
    }

    public function getAvailableQuantityAttribute(): int
    {
        return $this->quantity_on_hand - $this->quantity_reserved;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function isLowOnStock(): bool
    {
        return ! $this->isArchived() && $this->available_quantity <= $this->reorder_level;
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    public function scopeSearch(Builder $query, string $term): void
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(fn (Builder $query) => $query->where('sku', 'like', $like)->orWhere('name', 'like', $like));
    }
}

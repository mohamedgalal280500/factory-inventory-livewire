<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'created_by',
        'status',
        'total_cents',
        'due_date',
        'notes',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'total_cents' => 'integer',
        'due_date' => 'date',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(OrderStatusChange::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Derived from the id, so two orders can never be given the same number.
     */
    public function getNumberAttribute(): string
    {
        return sprintf('SO-%06d', $this->id);
    }

    public function isDraft(): bool
    {
        return $this->status === OrderStatus::Draft;
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && $this->due_date->isBefore(today())
            && in_array($this->status, [OrderStatus::Draft, OrderStatus::Confirmed, OrderStatus::Processing], true);
    }

    /**
     * Match an order number ("SO-000042", "42") or part of a customer name.
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $query->where(function (Builder $query) use ($term): void {
            $query->whereHas('customer', fn (Builder $query) => $query->where('name', 'like', '%'.addcslashes($term, '%_\\').'%'));

            if (preg_match('/^(?:SO-)?(\d{1,18})$/i', $term, $matches) === 1) {
                $query->orWhere('id', (int) $matches[1]);
            }
        });
    }
}

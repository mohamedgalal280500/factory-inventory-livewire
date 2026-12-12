<?php

namespace App\Http\Livewire\Stock;

use App\Enums\MovementType;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The stock ledger: a page of its own, or one product's history when given a product.
 */
class MovementIndex extends Component
{
    use WithPagination;

    public ?Product $product = null;

    public string $search = '';

    public string $type = '';

    /**
     * @var array<string, string>
     */
    protected $listeners = ['stockChanged' => 'resetPage'];

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $movements = StockMovement::query()
            ->with(['product', 'user', 'order'])
            ->when($this->product, fn (Builder $query, Product $product) => $query->whereBelongsTo($product))
            ->when(MovementType::tryFrom($this->type), fn (Builder $query, MovementType $type) => $query->where('type', $type))
            ->when(trim($this->search), fn (Builder $query, string $term) => $query->whereHas(
                'product',
                fn (Builder $query) => $query->search($term),
            ))
            ->latest('id')
            ->paginate($this->product ? 10 : 20);

        return view('livewire.stock.movement-index', [
            'movements' => $movements,
            'types' => MovementType::cases(),
        ])->layoutData(['header' => 'Stock movements']);
    }
}

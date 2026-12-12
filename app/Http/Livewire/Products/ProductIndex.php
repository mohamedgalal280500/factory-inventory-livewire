<?php

namespace App\Http\Livewire\Products;

use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class ProductIndex extends Component
{
    use WithPagination;

    private const SORTABLE = ['sku', 'name', 'price_cents', 'quantity_on_hand'];

    public string $search = '';

    public string $type = '';

    public string $status = 'active';

    public string $sort = 'name';

    public string $direction = 'asc';

    /**
     * @var array<string, array{except: string}>
     */
    protected $queryString = [
        'search' => ['except' => ''],
        'type' => ['except' => ''],
        'status' => ['except' => 'active'],
        'sort' => ['except' => 'name'],
        'direction' => ['except' => 'asc'],
    ];

    public function updated(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        $this->direction = $this->sort === $field && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $field;
        $this->resetPage();
    }

    public function render(): View
    {
        // The filters come from the URL, so unknown values fall back to the defaults.
        $sort = in_array($this->sort, self::SORTABLE, true) ? $this->sort : 'name';
        $direction = $this->direction === 'desc' ? 'desc' : 'asc';

        $products = Product::query()
            ->with('openLowStockAlert')
            ->when(
                $this->status === 'archived',
                fn (Builder $query) => $query->whereNotNull('archived_at'),
                fn (Builder $query) => $query->active(),
            )
            ->when($this->status === 'low', fn (Builder $query) => $query->has('openLowStockAlert'))
            ->when(ProductType::tryFrom($this->type), fn (Builder $query, ProductType $type) => $query->where('type', $type))
            ->when(trim($this->search), fn (Builder $query, string $term) => $query->search($term))
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate(15);

        return view('livewire.products.product-index', [
            'products' => $products,
            'types' => ProductType::cases(),
        ])->layoutData(['header' => 'Products']);
    }
}

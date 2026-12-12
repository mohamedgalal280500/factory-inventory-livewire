<?php

namespace App\Http\Livewire\Products;

use App\Actions\Inventory\ArchiveProduct;
use App\Actions\Inventory\RestoreProduct;
use App\Http\Livewire\Concerns\ReportsBusinessRules;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class ProductShow extends Component
{
    use AuthorizesRequests;
    use ReportsBusinessRules;

    public Product $product;

    /**
     * @var array<string, string>
     */
    protected $listeners = ['stockChanged' => '$refresh'];

    public function archive(ArchiveProduct $archiveProduct): void
    {
        $this->authorize('update', $this->product);

        if ($this->attempt(fn () => $archiveProduct->handle($this->product))) {
            $this->product->refresh();
            $this->banner('Product archived.');
        }
    }

    public function restore(RestoreProduct $restoreProduct): void
    {
        $this->authorize('update', $this->product);

        $restoreProduct->handle($this->product);
        $this->product->refresh();
        $this->banner('Product restored.');
    }

    public function render(): View
    {
        $this->product->load('openLowStockAlert');

        return view('livewire.products.product-show')
            ->layoutData(['header' => $this->product->name]);
    }
}

<?php

namespace App\Http\Livewire\Products;

use App\Actions\Inventory\SaveProduct;
use App\DataTransferObjects\ProductData;
use App\Enums\ProductType;
use App\Enums\UnitOfMeasure;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Livewire\Component;

class ProductForm extends Component
{
    use AuthorizesRequests;

    public Product $product;

    public string $sku = '';

    public string $name = '';

    public string $description = '';

    public string $type = '';

    public string $unit = '';

    public string $price = '';

    public string $reorderLevel = '0';

    public function mount(Product $product): void
    {
        $this->product = $product;
        $this->authorizeSaving();

        $this->type = ($product->type ?? ProductType::FinishedGood)->value;
        $this->unit = ($product->unit ?? UnitOfMeasure::Piece)->value;

        if ($product->exists) {
            $this->sku = $product->sku;
            $this->name = $product->name;
            $this->description = (string) $product->description;
            $this->price = Money::toInput($product->price_cents);
            $this->reorderLevel = (string) $product->reorder_level;
        }
    }

    public function save(SaveProduct $saveProduct): void
    {
        $this->authorizeSaving();

        $this->sku = Str::upper(trim($this->sku));
        $this->validate();

        $product = $saveProduct->handle(new ProductData(
            sku: $this->sku,
            name: trim($this->name),
            description: trim($this->description) ?: null,
            type: ProductType::from($this->type),
            unit: UnitOfMeasure::from($this->unit),
            priceCents: Money::toCents($this->price),
            reorderLevel: (int) $this->reorderLevel,
        ), $this->product->exists ? $this->product : null);

        session()->flash('flash.banner', 'Product saved.');

        $this->redirectRoute('products.show', $product);
    }

    public function render(): View
    {
        return view('livewire.products.product-form', [
            'types' => ProductType::cases(),
            'units' => UnitOfMeasure::cases(),
        ])->layoutData(['header' => $this->product->exists ? "Edit {$this->product->name}" : 'New product']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9][A-Z0-9-]*$/', Rule::unique('products', 'sku')->ignore($this->product)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', new Enum(ProductType::class)],
            'unit' => ['required', new Enum(UnitOfMeasure::class)],
            'price' => ['required', 'regex:'.Money::INPUT_PATTERN],
            'reorderLevel' => ['required', 'integer', 'between:0,1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'sku.regex' => 'Use letters, numbers and dashes only.',
            'price.regex' => 'Enter an amount such as 49.90.',
        ];
    }

    private function authorizeSaving(): void
    {
        $this->product->exists
            ? $this->authorize('update', $this->product)
            : $this->authorize('create', Product::class);
    }
}

<?php

namespace App\Http\Livewire\Orders;

use App\Actions\Orders\SaveDraftOrder;
use App\DataTransferObjects\OrderData;
use App\DataTransferObjects\OrderLineData;
use App\Enums\ProductType;
use App\Http\Livewire\Concerns\ReportsBusinessRules;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

class OrderForm extends Component
{
    use AuthorizesRequests;
    use ReportsBusinessRules;

    private const MAX_LINES = 50;

    private const MAX_QUANTITY = 1000000;

    public Order $order;

    public string $customerId = '';

    public string $dueDate = '';

    public string $notes = '';

    /**
     * @var array<int, array{product_id: string|int, quantity: string|int}>
     */
    public array $lines = [];

    public function mount(Order $order): void
    {
        $this->order = $order;

        if (! $order->exists) {
            $this->addLine();

            return;
        }

        $this->authorize('update', $order);

        $this->customerId = (string) $order->customer_id;
        $this->dueDate = (string) $order->due_date?->toDateString();
        $this->notes = (string) $order->notes;
        $this->lines = $order->items
            ->map(fn (OrderItem $item): array => $item->only('product_id', 'quantity'))
            ->all();
    }

    public function addLine(): void
    {
        if (count($this->lines) < self::MAX_LINES) {
            $this->lines[] = ['product_id' => '', 'quantity' => '1'];
        }
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->resetErrorBag();
    }

    public function save(SaveDraftOrder $saveDraftOrder): void
    {
        $this->validate();

        $data = new OrderData(
            customerId: (int) $this->customerId,
            lines: array_map(
                fn (array $line): OrderLineData => new OrderLineData((int) $line['product_id'], (int) $line['quantity']),
                array_values($this->lines),
            ),
            dueDate: $this->dueDate === '' ? null : CarbonImmutable::parse($this->dueDate),
            notes: trim($this->notes) ?: null,
        );

        $this->attempt(function () use ($saveDraftOrder, $data): void {
            $order = $saveDraftOrder->handle($data, Auth::user(), $this->order->exists ? $this->order : null);

            session()->flash('flash.banner', "Order {$order->number} saved as a draft.");
            $this->redirectRoute('orders.show', $order);
        });
    }

    public function render(): View
    {
        $products = $this->orderableProducts();
        $lineTotals = $this->lineTotals($products);

        return view('livewire.orders.order-form', [
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name']),
            'products' => $products,
            'lineTotals' => $lineTotals,
            'totalCents' => array_sum($lineTotals),
        ])->layoutData(['header' => $this->order->exists ? "Edit {$this->order->number}" : 'New order']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'customerId' => ['required', 'integer', 'exists:customers,id'],
            'dueDate' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'max:'.self::MAX_LINES],
            'lines.*.product_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id')->where('type', ProductType::FinishedGood->value)->whereNull('archived_at'),
            ],
            'lines.*.quantity' => ['required', 'integer', 'between:1,'.self::MAX_QUANTITY],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'lines.required' => 'Add at least one product.',
            'lines.*.product_id.required' => 'Choose a product.',
            'lines.*.product_id.distinct' => 'This product is already on the order.',
            'lines.*.product_id.exists' => 'This product is no longer available.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'customerId' => 'customer',
            'dueDate' => 'due date',
            'lines.*.quantity' => 'quantity',
        ];
    }

    /**
     * @return Collection<int, Product>
     */
    private function orderableProducts(): Collection
    {
        return Product::query()
            ->active()
            ->where('type', ProductType::FinishedGood)
            ->orderBy('name')
            ->get()
            ->keyBy('id');
    }

    /**
     * A preview in cents while typing. SaveDraftOrder works out the totals that are saved.
     * Quantities are capped here because they have not been validated yet.
     *
     * @param  Collection<int, Product>  $products
     * @return array<int, int>
     */
    private function lineTotals(Collection $products): array
    {
        return array_map(
            fn (array $line): int => ($products->get((int) $line['product_id'])?->price_cents ?? 0)
                * min(max(0, (int) $line['quantity']), self::MAX_QUANTITY),
            $this->lines,
        );
    }
}

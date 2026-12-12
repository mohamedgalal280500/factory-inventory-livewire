<?php

namespace App\Http\Livewire\Stock;

use App\Actions\Inventory\RecordStockMovement;
use App\DataTransferObjects\StockMovementData;
use App\Enums\MovementType;
use App\Http\Livewire\Concerns\ReportsBusinessRules;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Enum;
use Livewire\Component;

class RecordMovementForm extends Component
{
    use AuthorizesRequests;
    use ReportsBusinessRules;

    public Product $product;

    public string $type = 'receipt';

    public string $quantity = '';

    public string $reason = '';

    public function save(RecordStockMovement $recordStockMovement): void
    {
        $this->validate();
        $type = MovementType::from($this->type);
        $this->authorize('recordMovement', [$this->product, $type]);

        $recorded = $this->attempt(fn () => $recordStockMovement->handle(new StockMovementData(
            product: $this->product,
            type: $type,
            quantity: (int) $this->quantity,
            user: Auth::user(),
            reason: trim($this->reason) ?: null,
        )));

        if ($recorded) {
            $this->reset('type', 'quantity', 'reason');
            $this->emit('stockChanged');
            $this->banner('Stock updated.');
        }
    }

    public function render(): View
    {
        return view('livewire.stock.record-movement-form', [
            'types' => array_filter(
                MovementType::cases(),
                fn (MovementType $type): bool => Auth::user()->can('recordMovement', [$this->product, $type]),
            ),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        $isAdjustment = $this->type === MovementType::Adjustment->value;

        return [
            'type' => ['required', new Enum(MovementType::class)],
            'quantity' => ['required', 'integer', 'not_in:0', $isAdjustment ? 'between:-1000000,1000000' : 'between:1,1000000'],
            'reason' => [$this->type === MovementType::Receipt->value ? 'nullable' : 'required', 'string', 'max:255'],
        ];
    }
}

<x-page>
    <x-card>
        <div class="flex flex-wrap items-start justify-between gap-4 p-6">
            <div class="space-y-1">
                <div class="flex items-center gap-3">
                    <span class="font-mono text-sm text-gray-500">{{ $product->sku }}</span>
                    <x-badge>{{ $product->type->label() }}</x-badge>
                    @if ($product->isArchived())
                        <x-badge color="amber">Archived</x-badge>
                    @elseif ($product->openLowStockAlert)
                        <x-badge color="red">Low stock</x-badge>
                    @endif
                </div>
                @if ($product->description)
                    <p class="max-w-2xl text-sm text-gray-600">{{ $product->description }}</p>
                @endif
            </div>

            @can('update', $product)
                <div class="flex items-center gap-3">
                    @if ($product->isArchived())
                        <x-jet-secondary-button wire:click="restore" wire:loading.attr="disabled">Restore</x-jet-secondary-button>
                    @else
                        <x-jet-secondary-button wire:click="archive" wire:loading.attr="disabled">Archive</x-jet-secondary-button>
                    @endif
                    <x-button-link href="{{ route('products.edit', $product) }}">Edit</x-button-link>
                </div>
            @endcan
        </div>

        <dl class="grid grid-cols-2 sm:grid-cols-5 border-t border-gray-100 divide-gray-100 sm:divide-x text-sm">
            @foreach ([
                'On hand' => number_format($product->quantity_on_hand).' '.$product->unit->value,
                'Reserved' => number_format($product->quantity_reserved).' '.$product->unit->value,
                'Available' => number_format($product->available_quantity).' '.$product->unit->value,
                'Reorder level' => number_format($product->reorder_level).' '.$product->unit->value,
                'Price per unit' => App\Support\Money::format($product->price_cents),
            ] as $term => $value)
                <div class="px-6 py-4">
                    <dt class="text-gray-500">{{ $term }}</dt>
                    <dd class="mt-1 text-lg font-semibold text-gray-900 tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </x-card>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        @unless ($product->isArchived())
            @livewire('stock.record-movement-form', ['product' => $product], key('record-movement'))
        @endunless

        <div class="{{ $product->isArchived() ? 'lg:col-span-3' : 'lg:col-span-2' }}">
            @livewire('stock.movement-index', ['product' => $product], key('movements'))
        </div>
    </div>
</x-page>

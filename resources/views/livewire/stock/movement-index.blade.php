<div class="{{ $product ? '' : 'max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6' }}">
    @unless ($product)
        <div class="flex flex-wrap items-center gap-3">
            <x-jet-input type="search" wire:model.debounce.300ms="search" placeholder="Search SKU or product" aria-label="Search movements" class="w-full sm:w-64" />

            <x-select wire:model="type" aria-label="Movement type">
                <option value="">All movements</option>
                @foreach ($types as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </x-select>
        </div>
    @endunless

    <x-card :title="$product ? 'Stock history' : null">
        <x-table>
            <x-slot name="head">
                <x-th>Date</x-th>
                @unless ($product)
                    <x-th>Product</x-th>
                @endunless
                <x-th>Type</x-th>
                <x-th numeric>Change</x-th>
                <x-th numeric>Balance</x-th>
                <x-th>Reason</x-th>
                <x-th>By</x-th>
            </x-slot>

            @forelse ($movements as $movement)
                <tr wire:key="movement-{{ $movement->id }}">
                    <x-td class="whitespace-nowrap">{{ $movement->created_at->format('j M Y, H:i') }}</x-td>
                    @unless ($product)
                        <x-td><x-link href="{{ route('products.show', $movement->product_id) }}">{{ $movement->product->name }}</x-link></x-td>
                    @endunless
                    <x-td><x-badge :color="$movement->type->color()">{{ $movement->type->label() }}</x-badge></x-td>
                    <x-td numeric class="font-semibold {{ $movement->quantity > 0 ? 'text-green-700' : 'text-red-700' }}">{{ $movement->quantity > 0 ? '+' : '' }}{{ number_format($movement->quantity) }}</x-td>
                    <x-td numeric>{{ number_format($movement->balance_after) }}</x-td>
                    <x-td>
                        @if ($movement->order)
                            <x-link href="{{ route('orders.show', $movement->order_id) }}">{{ $movement->order->number }}</x-link>
                        @else
                            {{ $movement->reason ?? '—' }}
                        @endif
                    </x-td>
                    <x-td class="whitespace-nowrap">{{ $movement->user->name }}</x-td>
                </tr>
            @empty
                <x-empty-row :columns="$product ? 6 : 7">No stock movements yet.</x-empty-row>
            @endforelse
        </x-table>

        @if ($movements->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $movements->links() }}</div>
        @endif
    </x-card>
</div>

<x-page>
    <div class="flex flex-wrap items-center gap-3">
        <x-jet-input type="search" wire:model.debounce.300ms="search" placeholder="Search SKU or name" aria-label="Search products" class="w-full sm:w-64" />

        <x-select wire:model="type" aria-label="Product type">
            <option value="">All types</option>
            @foreach ($types as $option)
                <option value="{{ $option->value }}">{{ $option->label() }}s</option>
            @endforeach
        </x-select>

        <x-select wire:model="status" aria-label="Stock status">
            <option value="active">Active</option>
            <option value="low">Low stock</option>
            <option value="archived">Archived</option>
        </x-select>

        @can('create', App\Models\Product::class)
            <x-button-link href="{{ route('products.create') }}" class="ml-auto">New product</x-button-link>
        @endcan
    </div>

    <x-card>
        <x-table>
            <x-slot name="head">
                <x-sortable-th field="sku" :sort="$sort" :direction="$direction">SKU</x-sortable-th>
                <x-sortable-th field="name" :sort="$sort" :direction="$direction">Product</x-sortable-th>
                <x-th>Type</x-th>
                <x-sortable-th field="price_cents" :sort="$sort" :direction="$direction" numeric>Price</x-sortable-th>
                <x-sortable-th field="quantity_on_hand" :sort="$sort" :direction="$direction" numeric>On hand</x-sortable-th>
                <x-th numeric>Reserved</x-th>
                <x-th numeric>Available</x-th>
                <x-th><span class="sr-only">Status</span></x-th>
            </x-slot>

            @forelse ($products as $product)
                <tr wire:key="product-{{ $product->id }}" class="hover:bg-gray-50">
                    <x-td class="font-mono text-xs whitespace-nowrap">{{ $product->sku }}</x-td>
                    <x-td><x-link href="{{ route('products.show', $product) }}">{{ $product->name }}</x-link></x-td>
                    <x-td class="whitespace-nowrap">{{ $product->type->label() }}</x-td>
                    <x-td numeric>{{ App\Support\Money::format($product->price_cents) }}</x-td>
                    <x-td numeric>{{ number_format($product->quantity_on_hand) }} {{ $product->unit->value }}</x-td>
                    <x-td numeric>{{ number_format($product->quantity_reserved) }}</x-td>
                    <x-td numeric class="font-semibold">{{ number_format($product->available_quantity) }}</x-td>
                    <x-td>
                        @if ($product->isArchived())
                            <x-badge>Archived</x-badge>
                        @elseif ($product->openLowStockAlert)
                            <x-badge color="red">Low stock</x-badge>
                        @endif
                    </x-td>
                </tr>
            @empty
                <x-empty-row columns="8">No products match these filters.</x-empty-row>
            @endforelse
        </x-table>

        @if ($products->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $products->links() }}</div>
        @endif
    </x-card>
</x-page>

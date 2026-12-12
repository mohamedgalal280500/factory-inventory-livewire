<x-page>
    <div class="flex flex-wrap items-center gap-3">
        <x-jet-input type="search" wire:model.debounce.300ms="search" placeholder="Search order number or customer" aria-label="Search orders" class="w-full sm:w-72" />

        <x-select wire:model="status" aria-label="Order status">
            <option value="">All statuses</option>
            @foreach ($statuses as $option)
                <option value="{{ $option->value }}">{{ $option->label() }}</option>
            @endforeach
        </x-select>

        <x-button-link href="{{ route('orders.create') }}" class="ml-auto">New order</x-button-link>
    </div>

    <x-card>
        <x-table>
            <x-slot name="head">
                <x-th>Order</x-th>
                <x-th>Customer</x-th>
                <x-th>Status</x-th>
                <x-th>Due</x-th>
                <x-th numeric>Products</x-th>
                <x-th numeric>Total</x-th>
                <x-th>Created</x-th>
            </x-slot>

            @forelse ($orders as $order)
                <tr wire:key="order-{{ $order->id }}" class="hover:bg-gray-50">
                    <x-td class="whitespace-nowrap"><x-link href="{{ route('orders.show', $order) }}">{{ $order->number }}</x-link></x-td>
                    <x-td>{{ $order->customer->name }}</x-td>
                    <x-td><x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge></x-td>
                    <x-td class="whitespace-nowrap">
                        {{ $order->due_date?->format('j M Y') ?? '—' }}
                        @if ($order->isOverdue())
                            <x-badge color="red">Overdue</x-badge>
                        @endif
                    </x-td>
                    <x-td numeric>{{ $order->items_count }}</x-td>
                    <x-td numeric>{{ App\Support\Money::format($order->total_cents) }}</x-td>
                    <x-td class="whitespace-nowrap">{{ $order->created_at->format('j M Y') }}</x-td>
                </tr>
            @empty
                <x-empty-row columns="7">No orders match these filters.</x-empty-row>
            @endforelse
        </x-table>

        @if ($orders->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $orders->links() }}</div>
        @endif
    </x-card>
</x-page>

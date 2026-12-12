<x-page wire:poll.30s>
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
        @foreach ($openStatuses as $status)
            <a href="{{ route('orders.index', ['status' => $status->value]) }}" class="bg-white shadow rounded-lg p-5 hover:ring-2 hover:ring-indigo-200 transition">
                <span class="block text-sm text-gray-500">{{ $status->label() }} orders</span>
                <span class="block mt-1 text-2xl font-semibold text-gray-900 tabular-nums">{{ number_format($orderCounts[$status->value] ?? 0) }}</span>
            </a>
        @endforeach

        <div class="col-span-2 bg-white shadow rounded-lg p-5">
            <span class="block text-sm text-gray-500">Stock value at list price</span>
            <span class="block mt-1 text-2xl font-semibold text-gray-900 tabular-nums">{{ App\Support\Money::format($stockValueCents) }}</span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <x-card title="Low stock ({{ $alertCount }})">
            <x-slot name="actions">
                <x-link href="{{ route('products.index', ['status' => 'low']) }}" class="text-sm">View all</x-link>
            </x-slot>

            <x-table>
                <x-slot name="head">
                    <x-th>Product</x-th>
                    <x-th numeric>Available</x-th>
                    <x-th numeric>Reorder at</x-th>
                    <x-th>Since</x-th>
                </x-slot>

                @forelse ($alerts as $alert)
                    <tr wire:key="alert-{{ $alert->id }}">
                        <x-td><x-link href="{{ route('products.show', $alert->product_id) }}">{{ $alert->product->name }}</x-link></x-td>
                        <x-td numeric class="font-semibold text-red-700">{{ number_format($alert->product->available_quantity) }} {{ $alert->product->unit->value }}</x-td>
                        <x-td numeric>{{ number_format($alert->product->reorder_level) }}</x-td>
                        <x-td class="whitespace-nowrap">{{ $alert->created_at->diffForHumans() }}</x-td>
                    </tr>
                @empty
                    <x-empty-row columns="4">Everything is above its reorder level.</x-empty-row>
                @endforelse
            </x-table>
        </x-card>

        <x-card title="Recent stock movements">
            <x-slot name="actions">
                <x-link href="{{ route('stock-movements.index') }}" class="text-sm">View all</x-link>
            </x-slot>

            <x-table>
                <x-slot name="head">
                    <x-th>Product</x-th>
                    <x-th>Type</x-th>
                    <x-th numeric>Change</x-th>
                    <x-th>When</x-th>
                </x-slot>

                @forelse ($movements as $movement)
                    <tr wire:key="movement-{{ $movement->id }}">
                        <x-td><x-link href="{{ route('products.show', $movement->product_id) }}">{{ $movement->product->name }}</x-link></x-td>
                        <x-td><x-badge :color="$movement->type->color()">{{ $movement->type->label() }}</x-badge></x-td>
                        <x-td numeric class="font-semibold {{ $movement->quantity > 0 ? 'text-green-700' : 'text-red-700' }}">{{ $movement->quantity > 0 ? '+' : '' }}{{ number_format($movement->quantity) }}</x-td>
                        <x-td class="whitespace-nowrap">{{ $movement->created_at->diffForHumans() }}</x-td>
                    </tr>
                @empty
                    <x-empty-row columns="4">No stock movements yet.</x-empty-row>
                @endforelse
            </x-table>
        </x-card>
    </div>
</x-page>

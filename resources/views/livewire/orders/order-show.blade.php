<x-page>
    <x-card>
        <div class="flex flex-wrap items-start justify-between gap-4 p-6">
            <div class="space-y-2">
                <div class="flex items-center gap-3">
                    <x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge>
                    @if ($order->isOverdue())
                        <x-badge color="red">Overdue</x-badge>
                    @endif
                </div>
                <p class="text-lg font-semibold text-gray-900">{{ $order->customer->name }}</p>
                <p class="text-sm text-gray-500">
                    Created by {{ $order->creator->name }} on {{ $order->created_at->format('j M Y') }}
                    @if ($order->due_date)
                        · Due {{ $order->due_date->format('j M Y') }}
                    @endif
                </p>
                @if ($order->notes)
                    <p class="max-w-2xl text-sm text-gray-600 whitespace-pre-line">{{ $order->notes }}</p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-3">
                @can('update', $order)
                    <x-link href="{{ route('orders.edit', $order) }}" class="text-sm">Edit</x-link>
                @endcan
                @if ($canCancel)
                    <x-jet-secondary-button wire:click="$set('confirmingCancellation', true)">Cancel order</x-jet-secondary-button>
                @endif
                @foreach ($nextStatuses as $status)
                    <x-jet-button type="button" wire:click="moveTo('{{ $status->value }}')" wire:loading.attr="disabled">{{ $status->actionLabel() }}</x-jet-button>
                @endforeach
            </div>
        </div>
    </x-card>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <x-card title="Products" class="lg:col-span-2">
            <x-table>
                <x-slot name="head">
                    <x-th>Product</x-th>
                    <x-th numeric>Quantity</x-th>
                    @if ($order->isDraft())
                        <x-th numeric>Available</x-th>
                    @endif
                    <x-th numeric>Unit price</x-th>
                    <x-th numeric>Total</x-th>
                </x-slot>

                @foreach ($order->items as $item)
                    <tr wire:key="item-{{ $item->id }}">
                        <x-td>
                            <x-link href="{{ route('products.show', $item->product_id) }}">{{ $item->product->name }}</x-link>
                            <span class="block font-mono text-xs text-gray-500">{{ $item->product->sku }}</span>
                        </x-td>
                        <x-td numeric>{{ number_format($item->quantity) }} {{ $item->product->unit->value }}</x-td>
                        @if ($order->isDraft())
                            <x-td numeric class="{{ $item->quantity > $item->product->available_quantity ? 'text-red-700 font-semibold' : '' }}">{{ number_format($item->product->available_quantity) }}</x-td>
                        @endif
                        <x-td numeric>{{ App\Support\Money::format($item->unit_price_cents) }}</x-td>
                        <x-td numeric>{{ App\Support\Money::format($item->line_total_cents) }}</x-td>
                    </tr>
                @endforeach

                <tr class="bg-gray-50 font-semibold text-gray-900">
                    <x-td colspan="{{ $order->isDraft() ? 4 : 3 }}">Total</x-td>
                    <x-td numeric>{{ App\Support\Money::format($order->total_cents) }}</x-td>
                </tr>
            </x-table>
        </x-card>

        <x-card title="History">
            <ol class="p-6 space-y-5">
                @foreach ($order->statusChanges->sortByDesc('id') as $change)
                    <li wire:key="change-{{ $change->id }}" class="text-sm">
                        <x-badge :color="$change->to_status->color()">{{ $change->to_status->label() }}</x-badge>
                        <p class="mt-1 text-gray-500">{{ $change->user->name }}, {{ $change->created_at->format('j M Y, H:i') }}</p>
                        @if ($change->note)
                            <p class="mt-1 text-gray-700">{{ $change->note }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </x-card>
    </div>

    <x-jet-dialog-modal wire:model="confirmingCancellation" maxWidth="lg">
        <x-slot name="title">Cancel order {{ $order->number }}?</x-slot>

        <x-slot name="content">
            <p class="text-sm text-gray-600">A cancelled order cannot be reopened. Any stock reserved for it becomes available again.</p>
            <x-field name="cancellationReason" label="Reason" class="mt-4">
                <x-jet-input id="cancellationReason" type="text" wire:model.defer="cancellationReason" wire:keydown.enter="cancel" class="mt-1 w-full" />
            </x-field>
        </x-slot>

        <x-slot name="footer">
            <x-jet-secondary-button wire:click="$set('confirmingCancellation', false)">Keep order</x-jet-secondary-button>
            <x-jet-danger-button class="ml-3" wire:click="cancel" wire:loading.attr="disabled">Cancel order</x-jet-danger-button>
        </x-slot>
    </x-jet-dialog-modal>
</x-page>

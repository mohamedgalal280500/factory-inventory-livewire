<x-page>
    <form wire:submit.prevent="save" class="space-y-6">
        <x-card title="Details">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 p-6">
                <x-field name="customerId" label="Customer">
                    <x-select id="customerId" wire:model.defer="customerId" class="mt-1 w-full">
                        <option value="">Choose a customer</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </x-select>
                    <p class="mt-1 text-xs text-gray-500">Not in the list? <x-link href="{{ route('customers.index') }}">Add a customer</x-link> first.</p>
                </x-field>

                <x-field name="dueDate" label="Due date (optional)">
                    <x-jet-input id="dueDate" type="date" wire:model.defer="dueDate" class="mt-1 w-full" />
                </x-field>

                <x-field name="notes" label="Notes (optional)" class="sm:col-span-2">
                    <x-textarea id="notes" rows="2" wire:model.defer="notes" class="mt-1 w-full" />
                </x-field>
            </div>
        </x-card>

        <x-card title="Products">
            <x-slot name="actions">
                <x-jet-secondary-button wire:click="addLine">Add product</x-jet-secondary-button>
            </x-slot>

            <div class="p-6 space-y-4">
                <x-jet-input-error for="lines" />

                @forelse ($lines as $index => $line)
                    @php($selected = $products->get((int) $line['product_id']))

                    <div wire:key="line-{{ $index }}" class="grid grid-cols-12 gap-3 items-start">
                        <div class="col-span-12 sm:col-span-6">
                            <x-select wire:model="lines.{{ $index }}.product_id" aria-label="Product" class="w-full">
                                <option value="">Choose a product</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }})</option>
                                @endforeach
                            </x-select>
                            <x-jet-input-error for="lines.{{ $index }}.product_id" class="mt-1" />
                            @if ($selected)
                                <p class="mt-1 text-xs {{ (int) $line['quantity'] > $selected->available_quantity ? 'text-amber-700 font-medium' : 'text-gray-500' }}">
                                    {{ number_format($selected->available_quantity) }} {{ $selected->unit->value }} available
                                </p>
                            @endif
                        </div>

                        <div class="col-span-4 sm:col-span-2">
                            <x-jet-input type="number" min="1" step="1" wire:model.debounce.500ms="lines.{{ $index }}.quantity" aria-label="Quantity" class="w-full" />
                            <x-jet-input-error for="lines.{{ $index }}.quantity" class="mt-1" />
                        </div>

                        <div class="col-span-5 sm:col-span-3 pt-2 text-right text-sm tabular-nums text-gray-700">
                            {{ $selected ? App\Support\Money::format($selected->price_cents * max(0, (int) $line['quantity'])) : '—' }}
                        </div>

                        <div class="col-span-3 sm:col-span-1 pt-2 text-right">
                            <button type="button" wire:click="removeLine({{ $index }})" class="text-sm text-red-600 hover:text-red-800">Remove</button>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No products on this order yet.</p>
                @endforelse
            </div>

            <div class="flex items-center justify-between px-6 py-4 bg-gray-50 rounded-b-lg">
                <p class="text-sm text-gray-600">Total <span class="ml-2 text-lg font-semibold text-gray-900 tabular-nums">{{ App\Support\Money::format($totalCents) }}</span></p>
                <div class="flex items-center gap-4">
                    <x-link href="{{ $order->exists ? route('orders.show', $order) : route('orders.index') }}">Cancel</x-link>
                    <x-jet-button wire:loading.attr="disabled" wire:target="save">Save draft</x-jet-button>
                </div>
            </div>
        </x-card>
    </form>
</x-page>

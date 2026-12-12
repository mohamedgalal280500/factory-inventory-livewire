<x-page>
    <x-card class="max-w-3xl mx-auto">
        <form wire:submit.prevent="save">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 p-6">
                <x-field name="sku" label="SKU">
                    <x-jet-input id="sku" type="text" wire:model.defer="sku" class="mt-1 w-full uppercase" autofocus />
                </x-field>

                <x-field name="name" label="Name">
                    <x-jet-input id="name" type="text" wire:model.defer="name" class="mt-1 w-full" />
                </x-field>

                <x-field name="type" label="Type">
                    <x-select id="type" wire:model.defer="type" class="mt-1 w-full">
                        @foreach ($types as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </x-select>
                </x-field>

                <x-field name="unit" label="Unit">
                    <x-select id="unit" wire:model.defer="unit" class="mt-1 w-full">
                        @foreach ($units as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </x-select>
                </x-field>

                <x-field name="price" label="Price per unit ($)">
                    <x-jet-input id="price" type="text" inputmode="decimal" wire:model.defer="price" class="mt-1 w-full" />
                </x-field>

                <x-field name="reorderLevel" label="Reorder level">
                    <x-jet-input id="reorderLevel" type="number" min="0" step="1" wire:model.defer="reorderLevel" class="mt-1 w-full" />
                    <p class="mt-1 text-xs text-gray-500">Managers are alerted when available stock falls to this level.</p>
                </x-field>

                <x-field name="description" label="Description (optional)" class="sm:col-span-2">
                    <x-textarea id="description" rows="3" wire:model.defer="description" class="mt-1 w-full" />
                </x-field>
            </div>

            <div class="flex items-center justify-end gap-4 px-6 py-4 bg-gray-50 rounded-b-lg">
                <x-link href="{{ $product->exists ? route('products.show', $product) : route('products.index') }}">Cancel</x-link>
                <x-jet-button wire:loading.attr="disabled">Save product</x-jet-button>
            </div>
        </form>
    </x-card>
</x-page>

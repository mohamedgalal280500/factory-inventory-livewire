<x-card title="Record movement">
    <form wire:submit.prevent="save" class="p-6 space-y-4">
        <x-field name="type" label="Type">
            <x-select id="type" wire:model="type" class="mt-1 w-full">
                @foreach ($types as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </x-select>
        </x-field>

        <x-field name="quantity" :label="'Quantity ('.$product->unit->value.')'">
            <x-jet-input id="quantity" type="number" step="1" wire:model.defer="quantity" class="mt-1 w-full" />
            @if ($type === App\Enums\MovementType::Adjustment->value)
                <p class="mt-1 text-xs text-gray-500">Enter the difference, for example -3 if three are missing.</p>
            @endif
        </x-field>

        <x-field name="reason" :label="$type === App\Enums\MovementType::Receipt->value ? 'Reference (optional)' : 'Reason'">
            <x-jet-input id="reason" type="text" wire:model.defer="reason" class="mt-1 w-full" />
        </x-field>

        <x-jet-button wire:loading.attr="disabled" class="w-full justify-center">Record</x-jet-button>
    </form>
</x-card>

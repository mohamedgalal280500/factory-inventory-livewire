<x-page>
    <div class="flex flex-wrap items-center gap-3">
        <x-jet-input type="search" wire:model.debounce.300ms="search" placeholder="Search name or email" aria-label="Search customers" class="w-full sm:w-64" />
        <x-jet-button type="button" wire:click="create" class="ml-auto">New customer</x-jet-button>
    </div>

    <x-card>
        <x-table>
            <x-slot name="head">
                <x-th>Name</x-th>
                <x-th>Email</x-th>
                <x-th>Phone</x-th>
                <x-th>Address</x-th>
                <x-th numeric>Orders</x-th>
                <x-th><span class="sr-only">Actions</span></x-th>
            </x-slot>

            @forelse ($customers as $customer)
                <tr wire:key="customer-{{ $customer->id }}">
                    <x-td class="font-medium text-gray-900">{{ $customer->name }}</x-td>
                    <x-td>{{ $customer->email ?? '—' }}</x-td>
                    <x-td class="whitespace-nowrap">{{ $customer->phone ?? '—' }}</x-td>
                    <x-td>{{ $customer->address ?? '—' }}</x-td>
                    <x-td numeric>{{ $customer->orders_count }}</x-td>
                    <x-td class="text-right">
                        <button type="button" wire:click="edit({{ $customer->id }})" class="text-indigo-600 hover:text-indigo-900 font-medium">Edit</button>
                    </x-td>
                </tr>
            @empty
                <x-empty-row columns="6">No customers found.</x-empty-row>
            @endforelse
        </x-table>

        @if ($customers->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $customers->links() }}</div>
        @endif
    </x-card>

    <x-jet-dialog-modal wire:model="showingForm" maxWidth="lg">
        <x-slot name="title">{{ $editing ? 'Edit customer' : 'New customer' }}</x-slot>

        <x-slot name="content">
            <form id="customer-form" wire:submit.prevent="save" class="space-y-4">
                @foreach (['name' => 'Name', 'email' => 'Email (optional)', 'phone' => 'Phone (optional)', 'address' => 'Address (optional)'] as $field => $label)
                    <x-field :name="$field" :label="$label">
                        <x-jet-input id="{{ $field }}" type="{{ $field === 'email' ? 'email' : 'text' }}" wire:model.defer="{{ $field }}" class="mt-1 w-full" />
                    </x-field>
                @endforeach
            </form>
        </x-slot>

        <x-slot name="footer">
            <x-jet-secondary-button wire:click="$set('showingForm', false)">Cancel</x-jet-secondary-button>
            <x-jet-button form="customer-form" class="ml-3" wire:loading.attr="disabled">Save customer</x-jet-button>
        </x-slot>
    </x-jet-dialog-modal>
</x-page>

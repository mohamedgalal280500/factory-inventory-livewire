@props(['field', 'sort', 'direction', 'numeric' => false])

<th
    scope="col"
    aria-sort="{{ $sort === $field ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' }}"
    class="px-6 py-3 whitespace-nowrap {{ $numeric ? 'text-right' : 'text-left' }}"
>
    <button type="button" wire:click="sortBy('{{ $field }}')" class="uppercase tracking-wider font-medium hover:text-gray-800">
        {{ $slot }}
        <span aria-hidden="true">{{ $sort === $field ? ($direction === 'asc' ? '↑' : '↓') : '' }}</span>
    </button>
</th>

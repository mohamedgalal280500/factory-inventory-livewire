<div wire:poll.60s class="relative" x-data="{ open: false }" @click.away="open = false" @keydown.escape="open = false">
    <button type="button" @click="open = ! open" class="relative p-2 rounded-full text-gray-400 hover:text-gray-600 focus:outline-none focus:ring focus:ring-indigo-200" aria-label="{{ trans_choice(':count unread alert|:count unread alerts', $unreadCount) }}">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        @if ($unreadCount > 0)
            <span class="absolute top-0 right-0 inline-flex items-center justify-center h-5 min-w-[1.25rem] px-1 rounded-full bg-red-600 text-white text-xs font-semibold">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
        @endif
    </button>

    <div x-show="open" style="display: none;" class="absolute right-0 mt-2 w-72 sm:w-80 bg-white rounded-md shadow-lg ring-1 ring-black ring-opacity-5 z-50">
        <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100">
            <span class="text-sm font-semibold text-gray-900">Low-stock alerts</span>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllAsRead" class="text-xs font-medium text-indigo-600 hover:text-indigo-900">Mark all as read</button>
            @endif
        </div>

        @forelse ($notifications as $notification)
            <a wire:key="{{ $notification->id }}" href="{{ route('products.show', $notification->data['product_id']) }}" class="block px-4 py-3 text-sm hover:bg-gray-50">
                <span class="block font-medium text-gray-900">{{ $notification->data['product_name'] }}</span>
                <span class="block text-gray-500">{{ number_format($notification->data['available_quantity']) }} {{ $notification->data['unit'] }} available · {{ $notification->created_at->diffForHumans() }}</span>
            </a>
        @empty
            <p class="px-4 py-6 text-sm text-center text-gray-500">No new alerts.</p>
        @endforelse
    </div>
</div>

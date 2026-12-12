@props(['title' => null])

<section {{ $attributes->merge(['class' => 'bg-white shadow rounded-lg']) }}>
    @if ($title)
        <div class="flex items-center justify-between gap-4 px-6 py-4 border-b border-gray-100">
            <h2 class="text-base font-semibold text-gray-900">{{ $title }}</h2>
            {{ $actions ?? '' }}
        </div>
    @endif

    {{ $slot }}
</section>

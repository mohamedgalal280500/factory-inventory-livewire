@props(['name', 'label'])

<div {{ $attributes }}>
    <x-jet-label :for="$name" :value="$label" />
    {{ $slot }}
    <x-jet-input-error :for="$name" class="mt-1" />
</div>

@props(['numeric' => false])

<td {{ $attributes->merge(['class' => 'px-6 py-3 '.($numeric ? 'text-right tabular-nums whitespace-nowrap' : '')]) }}>{{ $slot }}</td>

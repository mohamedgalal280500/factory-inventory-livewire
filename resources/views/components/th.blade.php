@props(['numeric' => false])

<th scope="col" {{ $attributes->merge(['class' => 'px-6 py-3 font-medium whitespace-nowrap '.($numeric ? 'text-right' : 'text-left')]) }}>{{ $slot }}</th>

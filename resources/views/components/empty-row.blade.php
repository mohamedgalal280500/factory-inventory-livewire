@props(['columns'])

<tr>
    <td colspan="{{ $columns }}" class="px-6 py-10 text-center text-gray-500">{{ $slot }}</td>
</tr>

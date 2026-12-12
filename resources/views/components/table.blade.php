<div class="overflow-x-auto">
    <table {{ $attributes->merge(['class' => 'min-w-full divide-y divide-gray-200 text-sm']) }}>
        <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
            <tr>{{ $head }}</tr>
        </thead>
        <tbody class="divide-y divide-gray-100 text-gray-700">
            {{ $slot }}
        </tbody>
    </table>
</div>

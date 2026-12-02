@props(['label'])

<label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
    <span>{{ $label }}</span>
    <span class="mt-1 block">{{ $slot }}</span>
</label>

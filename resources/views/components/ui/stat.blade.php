@props(['label', 'value'])

<div {{ $attributes->class('rounded-xl bg-white px-4 py-3 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10') }}>
    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $label }}</div>
    <div class="mt-1 text-2xl font-bold tracking-tight text-gray-950 dark:text-white">{{ $value }}</div>
</div>

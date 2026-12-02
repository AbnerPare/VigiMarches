@props(['tone' => 'gray'])

@php
    $tones = [
        'gray' => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',
        'success' => 'bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-400',
        'warning' => 'bg-amber-50 text-amber-800 dark:bg-amber-500/10 dark:text-amber-300',
        'danger' => 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400',
        'info' => 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-md px-2 py-1 text-xs font-medium whitespace-nowrap', $tones[$tone] ?? $tones['gray']]) }}>
    {{ $slot }}
</span>

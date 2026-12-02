@props(['tone' => 'primary', 'type' => 'button'])

@php
    $tones = [
        'primary' => 'bg-gray-900 text-white hover:bg-gray-800 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-100',
        'ghost' => 'bg-white text-gray-700 ring-1 ring-gray-950/10 hover:bg-gray-50 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/15',
    ];
@endphp

<button type="{{ $type }}" {{ $attributes->class(['inline-flex items-center justify-center rounded-lg px-3 py-2 text-sm font-semibold shadow-sm disabled:opacity-60', $tones[$tone] ?? $tones['primary']]) }}>
    {{ $slot }}
</button>

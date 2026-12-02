@props([
    'tooltip',
    'type' => 'button',
    'href' => null,
    'tone' => 'default',
])

@php
    $tag = filled($href) ? 'a' : 'button';
    $tones = [
        'default' => 'text-gray-500 hover:bg-gray-50 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-gray-200',
        'danger' => 'text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10',
        'success' => 'text-green-600 hover:bg-green-50 hover:text-green-700 dark:text-green-400 dark:hover:bg-green-900/30',
    ];
@endphp

<span class="action-tip relative inline-flex">
    <{{ $tag }}
        @if ($tag === 'a')
            href="{{ $href }}"
        @else
            type="{{ $type }}"
        @endif
        aria-label="{{ $tooltip }}"
        {{ $attributes->class([
            'inline-flex size-9 shrink-0 items-center justify-center rounded-lg transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gray-900 disabled:opacity-60 dark:focus-visible:ring-white',
            $tones[$tone] ?? $tones['default'],
        ]) }}
    >
        {{ $slot }}
    </{{ $tag }}>
    <span role="tooltip" aria-hidden="true" class="action-tip-bubble">{{ $tooltip }}</span>
</span>

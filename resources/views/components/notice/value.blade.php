@props(['label', 'value' => null])

<div class="grid grid-cols-1 gap-1 border-t border-gray-100 py-3 sm:grid-cols-[11rem_minmax(0,1fr)] sm:gap-4 dark:border-white/10">
    <dt class="text-sm font-medium text-gray-500">{{ $label }}</dt>
    <dd class="text-sm text-gray-950 dark:text-white">
        @if (is_array($value) && $value !== [])
            {{ implode(' ; ', $value) }}
        @elseif (filled($value))
            {{ $value }}
        @else
            <span class="text-gray-400">{{ __('ui.not_written') }}</span>
        @endif
    </dd>
</div>

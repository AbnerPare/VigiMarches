{{-- Donut chart in SVG (circle of circumference 100, one stroke per segment) with its legend. --}}
@props(['segments', 'total', 'centerLabel' => __('au total')])

@php
    $tones = [
        'week' => ['stroke' => 'stroke-rose-500', 'dot' => 'bg-rose-500'],
        'month' => ['stroke' => 'stroke-amber-500', 'dot' => 'bg-amber-500'],
        'later' => ['stroke' => 'stroke-emerald-500', 'dot' => 'bg-emerald-500'],
        'past' => ['stroke' => 'stroke-gray-300 dark:stroke-gray-600', 'dot' => 'bg-gray-300 dark:bg-gray-600'],
    ];
    $offset = 25.0;
@endphp

<div {{ $attributes->class('flex flex-col items-center gap-5 sm:flex-row lg:flex-col xl:flex-row') }}>
    <div class="relative size-40 shrink-0">
        <svg viewBox="0 0 42 42" class="size-full" role="img" aria-label="{{ collect($segments)->map(fn ($s) => $s['label'].' : '.$s['count'])->implode(', ') }}">
            <circle cx="21" cy="21" r="15.9155" fill="none" stroke-width="5" class="stroke-gray-100 dark:stroke-white/5" />
            @if ($total > 0)
                @foreach ($segments as $segment)
                    @continue($segment['count'] === 0)
                    @php
                        $length = $segment['count'] / $total * 100;
                        $gap = count(array_filter($segments, fn ($s) => $s['count'] > 0)) > 1 ? 0.8 : 0;
                    @endphp
                    <circle
                        cx="21" cy="21" r="15.9155" fill="none" stroke-width="5"
                        class="{{ $tones[$segment['key']]['stroke'] ?? 'stroke-sky-500' }}"
                        stroke-dasharray="{{ round(max(0.01, $length - $gap), 3) }} {{ round(100 - max(0.01, $length - $gap), 3) }}"
                        stroke-dashoffset="{{ round($offset, 3) }}"
                    ><title>{{ $segment['label'] }} : {{ $segment['count'] }}</title></circle>
                    @php $offset -= $length; @endphp
                @endforeach
            @endif
        </svg>
        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
            <span class="text-3xl font-bold tracking-tight text-gray-950 tabular-nums dark:text-white">{{ number_format($total, 0, ',', ' ') }}</span>
            <span class="text-xs text-gray-500">{{ $centerLabel }}</span>
        </div>
    </div>
    <ul class="w-full min-w-0 space-y-2.5 text-sm" role="list">
        @foreach ($segments as $segment)
            <li class="flex items-center justify-between gap-3">
                <span class="flex min-w-0 items-center gap-2 text-gray-700 dark:text-gray-300">
                    <span class="{{ $tones[$segment['key']]['dot'] ?? 'bg-sky-500' }} size-2.5 shrink-0 rounded-full"></span>
                    <span class="truncate">{{ $segment['label'] }}</span>
                </span>
                <span class="shrink-0 font-semibold tabular-nums text-gray-950 dark:text-white">{{ number_format($segment['count'], 0, ',', ' ') }}</span>
            </li>
        @endforeach
    </ul>
</div>

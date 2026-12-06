{{-- Horizontal bars; each row: label, count, share of the total. --}}
@props(['rows', 'unit' => __('avis')])

@php
    $palette = ['bg-emerald-500', 'bg-sky-500', 'bg-violet-500', 'bg-amber-500', 'bg-rose-500', 'bg-teal-500', 'bg-indigo-500', 'bg-orange-500'];
    $largest = max(1, ...array_map(fn (array $row): int => $row['count'], $rows ?: [['count' => 1]]));
@endphp

<ul {{ $attributes->class('space-y-3.5') }} role="list">
    @foreach ($rows as $row)
        <li class="min-w-0">
            <div class="flex items-baseline justify-between gap-3 text-sm">
                <span class="min-w-0 truncate font-medium text-gray-800 dark:text-gray-200" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
                <span class="shrink-0 tabular-nums text-gray-950 dark:text-white">
                    <span class="font-semibold">{{ number_format($row['count'], 0, ',', ' ') }}</span>
                    <span class="ml-1 text-xs text-gray-500">{{ number_format($row['share'], 1, ',', ' ') }} %</span>
                </span>
            </div>
            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5" role="img" aria-label="{{ __(':label : :count :unit, :share %', ['label' => $row['label'], 'count' => $row['count'], 'unit' => $unit, 'share' => number_format($row['share'], 1, ',', ' ')]) }}">
                <div
                    class="{{ $row['other'] ? 'bg-gray-400 dark:bg-gray-500' : $palette[$loop->index % count($palette)] }} h-full rounded-full transition-[width] duration-500"
                    style="width: {{ round($row['count'] / $largest * 100, 2) }}%"
                ></div>
            </div>
        </li>
    @endforeach
</ul>

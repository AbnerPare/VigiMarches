{{-- Column chart drawn with CSS; the hidden list carries the same figures for screen readers. --}}
@props(['buckets', 'max', 'caption', 'unit' => __('avis')])

@php
    $count = count($buckets);
    $rawStep = max(1, $max / 4);
    $magnitude = 10 ** floor(log10($rawStep));
    $step = (int) max(1, collect([1, 2, 5, 10])->map(fn ($m) => $m * $magnitude)->first(fn ($candidate) => $candidate >= $rawStep));
    $top = max($step, (int) (ceil(max(1, $max) / $step) * $step));
    $ticks = range($top, 0, -$step);
    $labelEvery = max(1, (int) ceil($count / 8));
@endphp

<figure {{ $attributes->class('min-w-0') }}>
    <div class="flex gap-2" aria-hidden="true">
        <div class="flex h-52 shrink-0 flex-col justify-between text-right text-[0.6875rem] tabular-nums leading-none text-gray-400">
            @foreach ($ticks as $tick)
                <span class="-translate-y-1/2 first:translate-y-0 last:translate-y-0">{{ number_format($tick, 0, ',', ' ') }}</span>
            @endforeach
        </div>
        <div class="relative min-w-0 flex-1">
            <div class="pointer-events-none absolute inset-0 flex flex-col justify-between">
                @foreach ($ticks as $tick)
                    <div @class(['border-t', 'border-gray-200 dark:border-white/15' => $loop->last, 'border-dashed border-gray-100 dark:border-white/5' => ! $loop->last])></div>
                @endforeach
            </div>
            <div class="relative flex h-52 items-end gap-px sm:gap-1">
                @foreach ($buckets as $bucket)
                    @php
                        $height = $bucket['count'] > 0 ? max(1.5, $bucket['count'] / $top * 100) : 0;
                        $anchor = match (true) {
                            $loop->index < $count / 3 => 'left-0',
                            $loop->index >= $count * 2 / 3 => 'right-0',
                            default => 'left-1/2 -translate-x-1/2',
                        };
                    @endphp
                    <div class="vm-chart-column group relative flex h-full min-w-0 flex-1 items-end outline-none" tabindex="0">
                        <div
                            class="w-full rounded-t-[0.25rem] bg-emerald-600/85 transition-colors group-hover:bg-emerald-500 group-focus-visible:bg-emerald-500 dark:bg-emerald-500/80"
                            style="height: {{ round($height, 2) }}%"
                        ></div>
                        <div class="{{ $anchor }} pointer-events-none absolute z-10 hidden whitespace-nowrap rounded-lg bg-gray-950 px-2.5 py-1.5 text-xs text-white shadow-lg group-hover:block group-focus-visible:block dark:bg-white dark:text-gray-950" style="bottom: calc({{ round($height, 2) }}% + 0.5rem)">
                            <span class="block font-semibold tabular-nums">{{ number_format($bucket['count'], 0, ',', ' ') }} {{ $unit }}</span>
                            <span class="block text-white/70 first-letter:uppercase dark:text-gray-500">{{ $bucket['label'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex gap-px text-[0.6875rem] leading-none text-gray-500 sm:gap-1">
                @foreach ($buckets as $bucket)
                    <span class="min-w-0 flex-1 overflow-visible whitespace-nowrap text-center">
                        @if ($loop->index % $labelEvery === 0)
                            <span @class(['relative left-1/2 inline-block -translate-x-1/2', 'max-sm:hidden' => intdiv($loop->index, $labelEvery) % 2 === 1])>{{ $bucket['short'] }}</span>
                        @endif
                    </span>
                @endforeach
            </div>
        </div>
    </div>
    <figcaption class="sr-only">{{ $caption }}</figcaption>
    <ul class="sr-only">
        @foreach ($buckets as $bucket)
            <li>{{ $bucket['label'] }} : {{ $bucket['count'] }} {{ $unit }}</li>
        @endforeach
    </ul>
</figure>

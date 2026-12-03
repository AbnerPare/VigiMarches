{{-- Several series per period, side by side; the hidden list carries the same figures for screen readers. --}}
@props(['months', 'series', 'max', 'caption'])

@php
    $colors = [
        ['bar' => 'bg-sky-500 dark:bg-sky-400', 'dot' => 'bg-sky-500 dark:bg-sky-400'],
        ['bar' => 'bg-violet-500 dark:bg-violet-400', 'dot' => 'bg-violet-500 dark:bg-violet-400'],
        ['bar' => 'bg-emerald-600 dark:bg-emerald-500', 'dot' => 'bg-emerald-600 dark:bg-emerald-500'],
    ];
    $keys = array_keys($series);
    $rawStep = max(1, $max / 4);
    $magnitude = 10 ** floor(log10($rawStep));
    $step = (int) max(1, collect([1, 2, 5, 10])->map(fn ($m) => $m * $magnitude)->first(fn ($candidate) => $candidate >= $rawStep));
    $top = max($step, (int) (ceil(max(1, $max) / $step) * $step));
    $ticks = range($top, 0, -$step);
    $count = count($months);
@endphp

<figure {{ $attributes->class('min-w-0') }}>
    <ul class="mb-4 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-600 dark:text-gray-300" aria-hidden="true">
        @foreach ($keys as $position => $key)
            <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm {{ $colors[$position % 3]['dot'] }}"></span>{{ $series[$key] }}</li>
        @endforeach
    </ul>
    <div class="flex gap-2" aria-hidden="true">
        <div class="flex h-48 shrink-0 flex-col justify-between text-right text-[0.6875rem] tabular-nums leading-none text-gray-400">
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
            <div class="relative flex h-48 items-end gap-1 sm:gap-2">
                @foreach ($months as $month)
                    @php
                        $anchor = match (true) {
                            $loop->index < $count / 3 => 'left-0',
                            $loop->index >= $count * 2 / 3 => 'right-0',
                            default => 'left-1/2 -translate-x-1/2',
                        };
                    @endphp
                    <div class="vm-chart-column group relative flex h-full min-w-0 flex-1 items-end justify-center gap-px outline-none" tabindex="0">
                        @foreach ($keys as $position => $key)
                            @php $value = $month['values'][$key]; @endphp
                            <div class="w-full max-w-3 rounded-t-[0.2rem] {{ $colors[$position % 3]['bar'] }} opacity-90 transition-opacity group-hover:opacity-100" style="height: {{ $value > 0 ? round(max(2, $value / $top * 100), 2) : 0 }}%"></div>
                        @endforeach
                        <div class="pointer-events-none absolute bottom-full z-10 mb-2 hidden w-max min-w-36 rounded-lg bg-gray-950 px-3 py-2 text-xs text-white shadow-lg group-hover:block group-focus-visible:block dark:bg-white dark:text-gray-950 {{ $anchor }}">
                            <p class="font-semibold">{{ $month['label'] }}</p>
                            @foreach ($keys as $position => $key)
                                <p class="mt-1 flex items-center justify-between gap-3">
                                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-sm {{ $colors[$position % 3]['dot'] }}"></span>{{ $series[$key] }}</span>
                                    <span class="font-semibold tabular-nums">{{ $month['values'][$key] }}</span>
                                </p>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex gap-1 text-center text-[0.6875rem] leading-none text-gray-500 sm:gap-2">
                @foreach ($months as $month)
                    <span @class(['min-w-0 flex-1 truncate', 'max-sm:invisible' => $loop->index % 2 === 1])>{{ $month['short'] }}</span>
                @endforeach
            </div>
        </div>
    </div>
    <figcaption class="sr-only">{{ $caption }}</figcaption>
    <ul class="sr-only">
        @foreach ($months as $month)
            <li>{{ $month['label'] }} : {{ collect($keys)->map(fn ($key) => $series[$key].' '.$month['values'][$key])->implode(', ') }}</li>
        @endforeach
    </ul>
</figure>

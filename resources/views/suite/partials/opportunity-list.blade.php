<section class="mt-10">
    <h2 class="text-lg font-semibold text-gray-950 dark:text-white">{{ $heading }}</h2>
    @isset($intro)
        <p class="mt-2 max-w-3xl text-sm text-gray-600 dark:text-gray-400">{{ $intro }}</p>
    @endisset
    @if ($items === [])
        <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">{{ $empty }}</p>
    @else
        <ul class="mt-4 space-y-2 text-sm">
            @foreach ($items as $item)
                <li class="rounded-xl bg-white px-4 py-3 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <p class="font-medium text-gray-950 dark:text-white">{{ $item['title'] }}</p>
                    @if ($meta && (isset($item['authority']) || isset($item['when']) || isset($item['amount'])))
                        <p class="mt-1 text-gray-500">
                            {{ $item['authority'] ?? '' }}
                            @if (! empty($item['when'])) — {{ $item['when'] }} @endif
                            @if (! empty($item['amount'])) — {{ $item['amount'] }} @endif
                        </p>
                    @endif
                    <p class="mt-1 text-gray-600 dark:text-gray-300">{{ $item['basis'] }}</p>
                </li>
            @endforeach
        </ul>
    @endif
</section>

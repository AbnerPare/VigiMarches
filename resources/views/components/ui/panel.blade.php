@props(['title' => null, 'flush' => false])

<section {{ $attributes->class('rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10') }}>
    @if (filled($title) || isset($actions))
        <header class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-2 dark:border-white/10">
            <h2 class="text-sm font-semibold text-gray-950 dark:text-white">{{ $title }}</h2>
            @isset($actions)
                <div class="flex shrink-0 items-center gap-1">{{ $actions }}</div>
            @endisset
        </header>
    @endif
    @if ($flush)
        {{ $slot }}
    @else
        <div class="p-4">{{ $slot }}</div>
    @endif
</section>

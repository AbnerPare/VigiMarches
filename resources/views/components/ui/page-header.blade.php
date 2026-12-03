@props(['heading', 'badge' => null])

<div {{ $attributes->class('flex flex-wrap items-center justify-between gap-4') }}>
    <h1 class="flex min-w-0 items-center gap-2 text-2xl font-bold tracking-tight text-gray-950 dark:text-white">
        <span class="truncate">{{ $heading }}</span>
        @if (filled($badge))
            <span class="shrink-0 text-base font-normal text-gray-400" aria-hidden="true">&gt;</span>
            <span class="inline-flex max-w-full truncate rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium tracking-normal text-gray-600 dark:bg-white/10 dark:text-gray-300">{{ $badge }}</span>
        @endif
    </h1>
    @isset($actions)
        <div class="ms-auto flex shrink-0 items-center justify-end gap-1">{{ $actions }}</div>
    @endisset
</div>

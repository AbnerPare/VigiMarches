<div class="relative shrink-0" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
    <button
        type="button"
        class="relative flex h-9 w-9 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10"
        x-on:click="open = ! open"
        aria-label="{{ __('ui.notifications') }}"
        title="{{ __('ui.notifications') }}"
    >
        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
        </svg>
        @if ($count > 0)
            <span class="absolute -right-1 -top-1 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-red-500 px-1 text-xs font-bold text-white ring-2 ring-white dark:ring-gray-900">{{ $count > 99 ? '99+' : $count }}</span>
        @endif
    </button>

    <div x-show="open" x-cloak class="absolute right-0 top-11 z-30 w-80 overflow-hidden rounded-xl bg-white shadow-lg ring-1 ring-gray-950/10 dark:bg-gray-900 dark:ring-white/10">
        <div class="border-b border-gray-100 px-3 py-2 text-sm font-semibold text-gray-950 dark:border-white/10 dark:text-white">{{ __('ui.notifications') }}</div>
        <div class="max-h-80 overflow-y-auto">
            @forelse ($alerts as $alert)
                <a class="block px-3 py-2 hover:bg-gray-50 dark:hover:bg-white/5" href="{{ url('/revue') }}">
                    <span class="block text-sm font-medium text-gray-950 dark:text-white">{{ $alert->notice?->object ?: __('Rappel') }}</span>
                <span class="mt-0.5 block text-xs text-gray-500">{{ __('J-:days', ['days' => $alert->offset_days]) }} ·  {{ $alert->remind_on?->format('d M Y') }} · {{ \App\Support\ReviewLabels::reminder($alert->status) }}</span>
                </a>
            @empty
                <p class="px-3 py-4 text-sm text-gray-500">{{ __('ui.no_notifications') }}</p>
            @endforelse
        </div>
    </div>
</div>

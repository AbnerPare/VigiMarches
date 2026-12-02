<div
    class="fi-topbar-search relative min-w-0 flex-1 md:max-w-sm lg:max-w-md"
    x-on:keydown.window.prevent.meta.k="$refs.term.focus()"
    x-on:keydown.window.prevent.ctrl.k="$refs.term.focus()"
>
    <form action="{{ url('/avis') }}" method="get">
        <label class="sr-only" for="header-search">{{ __('ui.search_header') }}</label>
        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 3.48 9.74l3.64 3.64a.75.75 0 1 0 1.06-1.06l-3.64-3.64A5.5 5.5 0 0 0 9 3.5ZM5 9a4 4 0 1 1 8 0 4 4 0 0 1-8 0Z" clip-rule="evenodd"/>
        </svg>
        <input
            id="header-search"
            x-ref="term"
            name="q"
            type="search"
            wire:model.live.debounce.300ms="q"
            placeholder="{{ __('ui.search_header') }}"
            autocomplete="off"
            class="h-9 w-full rounded-lg border-0 bg-white pl-9 pr-12 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-900 dark:text-white dark:ring-white/15"
        >
        <kbd class="pointer-events-none absolute right-2 top-1/2 hidden -translate-y-1/2 text-xs text-gray-400 sm:block">⌘K</kbd>
    </form>

    @if (mb_strlen(trim($q)) >= 2)
        <div class="absolute left-0 right-0 top-11 z-30 overflow-hidden rounded-xl bg-white shadow-lg ring-1 ring-gray-950/10 dark:bg-gray-900 dark:ring-white/10">
            @forelse ($notices as $notice)
                <a class="block px-3 py-2 text-sm hover:bg-gray-50 dark:hover:bg-white/5" href="{{ url('/avis?q='.urlencode($notice->reference ?: $notice->object)) }}">
                    <span class="font-medium text-gray-950 dark:text-white">{{ $notice->object }}</span>
                    @if ($notice->reference)
                        <span class="mt-0.5 block text-gray-500">{{ $notice->reference }}</span>
                    @endif
                </a>
            @empty
                <p class="px-3 py-3 text-sm text-gray-500">{{ __('ui.search_empty') }}</p>
            @endforelse
        </div>
    @endif
</div>

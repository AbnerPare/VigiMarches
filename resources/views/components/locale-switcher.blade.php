@php
    $locales = \App\Http\Middleware\SetLocale::available();
    $current = app()->getLocale();
@endphp

@if (count($locales) > 1)
    <div class="locale-switcher relative shrink-0" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
        <button
            type="button"
            class="flex h-9 items-center gap-1 rounded-lg px-2 text-sm font-semibold uppercase text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10"
            x-on:click="open = ! open"
            x-bind:aria-expanded="open.toString()"
            aria-haspopup="true"
            aria-label="{{ __('ui.change_language') }} ({{ $locales[$current] ?? $current }})"
            title="{{ __('ui.change_language') }}"
        >
            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418" />
            </svg>
            <span class="hidden sm:inline">{{ $current }}</span>
        </button>

        <div x-show="open" x-cloak class="absolute right-0 top-11 z-30 w-44 overflow-hidden rounded-xl bg-white py-1 shadow-lg ring-1 ring-gray-950/10 dark:bg-gray-900 dark:ring-white/10" role="menu" aria-label="{{ __('ui.language') }}">
            @foreach ($locales as $code => $label)
                <form method="POST" action="{{ route('locale.switch', $code) }}">
                    @csrf
                    <button
                        type="submit"
                        role="menuitemradio"
                        aria-checked="{{ $code === $current ? 'true' : 'false' }}"
                        lang="{{ $code }}"
                        @class([
                            'flex w-full items-center justify-between gap-2 px-3 py-2 text-left text-sm hover:bg-gray-50 dark:hover:bg-white/5',
                            'font-semibold text-gray-950 dark:text-white' => $code === $current,
                            'text-gray-700 dark:text-gray-200' => $code !== $current,
                        ])
                    >
                        <span>{{ $label }}</span>
                        <span class="text-xs uppercase text-gray-400">{{ $code }}</span>
                    </button>
                </form>
            @endforeach
        </div>
    </div>
@endif

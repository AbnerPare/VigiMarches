{{-- Rows-per-page selector (WithPerPage::$perPage[page name]) and a sliding window of page links. --}}
@props(['paginator'])

@php
    $pageName = $paginator->getPageName();
    $sizes = \App\Support\PerPage::OPTIONS;
    $showSizes = $paginator->total() > min($sizes);
    $sizeId = 'per-page-'.$pageName;
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $window = $paginator->hasPages() ? \App\Support\PageWindow::make($current, $last) : [];
    $number = static fn (int $value): string => number_format($value, 0, ',', ' ');
    $control = 'h-9 min-w-9 items-center justify-center rounded-lg px-2.5 text-sm font-medium tabular-nums transition-colors focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600';
    $enabled = 'text-gray-700 ring-1 ring-gray-950/10 hover:bg-gray-50 dark:text-gray-300 dark:ring-white/10 dark:hover:bg-white/5';
    $disabled = 'cursor-not-allowed text-gray-300 ring-1 ring-gray-950/5 dark:text-gray-600 dark:ring-white/5';
@endphp

@if ($paginator->hasPages() || $showSizes)
    <div {{ $attributes->class('flex flex-wrap items-center justify-between gap-x-4 gap-y-3 border-t border-gray-100 px-3 py-3 dark:border-white/10') }}>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-gray-600 dark:text-gray-300">
            @if ($showSizes)
                <div class="flex shrink-0 items-center gap-2">
                    <label for="{{ $sizeId }}">{{ __('ui.per_page') }}</label>
                    <div class="w-20">
                        <select
                            id="{{ $sizeId }}"
                            class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15"
                            data-select2-search="false"
                            wire:model.live="perPage.{{ $pageName }}"
                        >
                            @foreach ($sizes as $size)
                                <option value="{{ $size }}" @selected($size === $paginator->perPage())>{{ $size }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif
            @if ($paginator->total() > 0 && $paginator->firstItem() !== null)
                <p>{{ __('ui.page_range', ['first' => $number($paginator->firstItem()), 'last' => $number($paginator->lastItem()), 'total' => $number($paginator->total())]) }}</p>
            @endif
        </div>

        @if ($paginator->hasPages())
            <nav class="flex items-center gap-1" aria-label="{{ __('ui.pagination') }}">
                @foreach ([
                    ['first', __('ui.page_first'), $paginator->onFirstPage(), "gotoPage(1, '{$pageName}')", 'M11 17l-5-5 5-5M18 17l-5-5 5-5'],
                    ['previous', __('ui.page_previous'), $paginator->onFirstPage(), "previousPage('{$pageName}')", 'M15 18l-6-6 6-6'],
                ] as [$key, $label, $off, $action, $path])
                    <button
                        type="button"
                        @if (! $off) wire:click="{{ $action }}" @endif
                        @disabled($off)
                        wire:loading.attr="disabled"
                        aria-label="{{ $label }}"
                        title="{{ $label }}"
                        wire:key="paginator-{{ $pageName }}-{{ $key }}"
                        class="{{ $control }} inline-flex {{ $off ? $disabled : $enabled }} {{ $key === 'first' ? 'gap-1' : '' }}"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}" /></svg>
                        @if ($key === 'first')
                            <span class="hidden md:inline">{{ __('ui.page_first') }}</span>
                        @endif
                    </button>
                @endforeach

                <span class="whitespace-nowrap px-2 text-sm tabular-nums text-gray-600 sm:hidden dark:text-gray-300">{{ __('ui.page_of', ['current' => $number($current), 'last' => $number($last)]) }}</span>

                @foreach ($window as $page)
                    @if ($page === null)
                        <span class="hidden h-9 min-w-6 items-end justify-center pb-2 text-sm text-gray-400 sm:inline-flex" aria-hidden="true">…</span>
                    @elseif ($page === $current)
                        <span class="{{ $control }} hidden bg-[#143028] text-white sm:inline-flex dark:bg-emerald-500 dark:text-gray-950" aria-current="page" wire:key="paginator-{{ $pageName }}-page{{ $page }}">{{ $number($page) }}</span>
                    @else
                        <button
                            type="button"
                            wire:click="gotoPage({{ $page }}, '{{ $pageName }}')"
                            wire:loading.attr="disabled"
                            wire:key="paginator-{{ $pageName }}-page{{ $page }}"
                            aria-label="{{ __('Go to page :page', ['page' => $page]) }}"
                            class="{{ $control }} {{ $enabled }} hidden sm:inline-flex"
                        >{{ $number($page) }}</button>
                    @endif
                @endforeach

                @foreach ([
                    ['next', __('ui.page_next'), ! $paginator->hasMorePages(), "nextPage('{$pageName}')", 'M9 18l6-6-6-6'],
                    ['last', __('ui.page_last'), ! $paginator->hasMorePages(), "gotoPage({$last}, '{$pageName}')", 'M13 17l5-5-5-5M6 17l5-5-5-5'],
                ] as [$key, $label, $off, $action, $path])
                    <button
                        type="button"
                        @if (! $off) wire:click="{{ $action }}" @endif
                        @disabled($off)
                        wire:loading.attr="disabled"
                        aria-label="{{ $label }}"
                        title="{{ $label }}"
                        wire:key="paginator-{{ $pageName }}-{{ $key }}"
                        class="{{ $control }} inline-flex {{ $off ? $disabled : $enabled }} {{ $key === 'last' ? 'gap-1' : '' }}"
                    >
                        @if ($key === 'last')
                            <span class="hidden md:inline">{{ __('ui.page_last') }}</span>
                        @endif
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}" /></svg>
                    </button>
                @endforeach
            </nav>
        @endif
    </div>
@endif

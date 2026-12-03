{{--
    Create / edit drawer, Performerp layout: [ linked drawers | main drawer | actions rail ].

    show        Alpine expression that opens the drawer. Leave null when Livewire renders it only while open.
    close       Alpine expression run on close (e.g. "$wire.closeDrawer()" or "formOpen = false").
    save        Livewire method called by Enregistrer / Enregistrer et fermer. Null hides both.
    saveKey     Remembers the preferred save action per screen.
    panels      Number of open drawers (main + linked, at most App\Support\DrawerStack::MAX), sizes the row.
                Each linked drawer has a handle on its right edge; widths are kept per saveKey in the browser.
    Slots: default (fields), actions (header icons), linked (x-ui.drawer-panel list), rail (x-ui.drawer-rail-button list).
--}}
@props([
    'title',
    'close',
    'subtitle' => null,
    'show' => null,
    'save' => null,
    'canSave' => true,
    'saveKey' => 'default',
    'searchable' => true,
    'panels' => 1,
])

@php
    $saveMethod = $canSave && filled($save) ? $save : null;
    $titleId = 'vm-drawer-title-'.\Illuminate\Support\Str::slug($saveKey);
    $hasRail = isset($rail) && $rail->hasActualContent();
@endphp

<div
    {{ $attributes->class('vm-drawer') }}
    x-data="vmDrawer(@js(['save' => $saveMethod, 'key' => $saveKey, 'confirm' => __('drawer.discard_confirm'), 'confirmTitle' => __('confirm.discard_title'), 'confirmLabel' => __('confirm.discard_label')]))"
    @if (filled($show))
        x-show="{{ $show }}"
        x-cloak
        x-effect="setOpen(Boolean({{ $show }}))"
    @else
        x-init="setOpen(true)"
    @endif
    x-on:vm-drawer-close="{{ $close }}"
    x-on:keydown.escape.window="onEscape($event)"
    x-on:keydown.ctrl.s.window="onSaveShortcut($event)"
    x-on:keydown.meta.s.window="onSaveShortcut($event)"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $titleId }}"
    style="--vm-drawer-panels: {{ max(1, (int) $panels) }};"
    data-vm-drawer
    data-drawer-size-key="{{ $saveKey }}"
>
    <div class="vm-drawer__overlay" x-on:click="requestClose()" aria-hidden="true"></div>

    <div class="vm-drawer__row">
        <div class="vm-drawer__panels" data-drawer-panels>
            {{ $linked ?? '' }}

            <section class="vm-drawer__panel" data-drawer-main data-drawer-key="main">
                <header class="vm-drawer__header">
                    <div class="vm-drawer__leading">
                        <h2 id="{{ $titleId }}" class="vm-drawer__title">{{ $title }}</h2>
                        @if (filled($subtitle))
                            <span class="vm-drawer__subtitle">{{ $subtitle }}</span>
                        @endif
                    </div>

                    <div class="vm-drawer__trailing">
                        {{ $actions ?? '' }}

                        @if ($saveMethod)
                            <x-ui.drawer-save />
                        @endif

                        <button
                            type="button"
                            class="vm-drawer__icon-btn vm-drawer__close"
                            x-on:click="requestClose()"
                            title="{{ __('drawer.close') }}"
                            aria-label="{{ __('drawer.close') }}"
                        >
                            <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </header>

                @if ($searchable)
                    <div class="vm-drawer__search">
                        <div class="vm-drawer__search-box">
                            <label class="sr-only" for="{{ $titleId }}-search">{{ __('drawer.search_fields') }}</label>
                            <input
                                id="{{ $titleId }}-search"
                                type="search"
                                class="vm-drawer__search-input"
                                placeholder="{{ __('drawer.search_fields') }}"
                                autocomplete="off"
                                x-model="fieldQuery"
                                x-on:input.debounce.150ms="filterFields()"
                                x-on:keydown.enter.prevent
                            >
                            <x-ui.icon name="magnifying-glass" class="vm-drawer__search-icon" />
                            <button
                                type="button"
                                class="vm-drawer__search-clear"
                                x-show="fieldQuery !== ''"
                                x-cloak
                                x-on:click="clearFieldSearch()"
                                aria-label="{{ __('drawer.clear_search') }}"
                            >
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                        <p
                            class="vm-drawer__search-count"
                            x-show="matchCount !== null"
                            x-cloak
                            x-text="@js(__('drawer.fields_count', ['count' => '__N__'])).replace('__N__', matchCount)"
                            aria-live="polite"
                        ></p>
                    </div>
                @endif

                <div class="vm-drawer__body" data-drawer-body>
                    {{ $slot }}
                </div>
            </section>
        </div>

        @if ($hasRail)
            <aside class="vm-drawer__rail" role="toolbar" aria-orientation="vertical" aria-label="{{ __('drawer.linked') }}">
                {{ $rail }}
            </aside>
        @endif
    </div>
</div>

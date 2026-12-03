{{--
    Linked drawer opened from the actions rail, shown left of the main drawer (Performerp relation drawer).
    close   Livewire action for the cross (wire:click).
    save    Optional Livewire action for the green check.
    href    Optional full page link for the linked record.
--}}
@props([
    'title',
    'close',
    'subtitle' => null,
    'save' => null,
    'saveLabel' => null,
    'href' => null,
    'flush' => false,
])

@php
    $sizeKey = (string) ($attributes->get('data-drawer-key') ?? $attributes->get('wire:key') ?? \Illuminate\Support\Str::slug($title));
@endphp

<section {{ $attributes->class('vm-drawer__panel')->merge(['data-drawer-key' => $sizeKey]) }} data-drawer-linked aria-label="{{ $title }}">
    <header class="vm-drawer__header">
        <div class="vm-drawer__leading">
            <h3 class="vm-drawer__title">{{ $title }}</h3>
            @if (filled($subtitle))
                <span class="vm-drawer__subtitle">{{ $subtitle }}</span>
            @endif
        </div>

        <div class="vm-drawer__trailing">
            {{ $actions ?? '' }}

            @if (filled($href))
                <a href="{{ $href }}" wire:navigate class="vm-drawer__icon-btn" title="{{ __('drawer.open_full_page') }}" aria-label="{{ __('drawer.open_full_page') }}">
                    <x-ui.icon name="arrow-top-right-on-square" />
                </a>
            @endif

            @if (filled($save))
                <button
                    type="button"
                    class="vm-drawer__icon-btn vm-drawer__icon-btn--success"
                    wire:click="{{ $save }}"
                    wire:loading.attr="disabled"
                    wire:target="{{ $save }}"
                    title="{{ $saveLabel ?? __('drawer.save') }}"
                    aria-label="{{ $saveLabel ?? __('drawer.save') }}"
                >
                    <span class="vm-drawer__save-icon" aria-hidden="true">
                        <svg wire:loading.remove wire:target="{{ $save }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        <svg wire:loading wire:target="{{ $save }}" class="animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                    </span>
                </button>
            @endif

            <button
                type="button"
                class="vm-drawer__icon-btn vm-drawer__close"
                wire:click="{{ $close }}"
                title="{{ __('drawer.close') }}"
                aria-label="{{ __('drawer.close') }} — {{ $title }}"
            >
                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </header>

    <div @class(['vm-drawer__body', 'vm-drawer__body--flush' => $flush])>
        {{ $slot }}
    </div>

    <div
        class="vm-drawer__resize"
        data-drawer-resize
        role="separator"
        aria-orientation="vertical"
        tabindex="0"
        aria-label="{{ __('drawer.resize', ['title' => $title]) }}"
        title="{{ __('drawer.resize_hint') }}"
    ></div>
</section>

{{-- One icon of the drawer actions rail, with an optional count under it (Performerp ticket-drawer-actions). --}}
@props([
    'icon',
    'label',
    'count' => null,
    'active' => false,
    'tone' => 'default',
    'href' => null,
])

@php
    $tag = filled($href) ? 'a' : 'button';
    $classes = [
        'vm-drawer__rail-btn',
        'vm-drawer__rail-btn--active' => $active,
        'vm-drawer__rail-btn--danger' => $tone === 'danger',
    ];
@endphp

<{{ $tag }}
    @if ($tag === 'a')
        href="{{ $href }}"
    @else
        type="button"
        @if ($tone !== 'danger')
            aria-pressed="{{ $active ? 'true' : 'false' }}"
        @endif
    @endif
    {{ $attributes->class($classes) }}
    aria-label="{{ $label }}{{ filled($count) ? ' ('.$count.')' : '' }}"
>
    <x-ui.icon :name="$icon" class="size-5 shrink-0" />
    @if (filled($count) && (int) $count > 0)
        <span class="vm-drawer__rail-count" aria-hidden="true">{{ $count }}</span>
    @endif
    <span class="vm-drawer__rail-tip" role="tooltip" aria-hidden="true">{{ $label }}</span>
</{{ $tag }}>

{{-- Actions of one card in a card list: same icon buttons as the actions column of x-ui.list. --}}
<div {{ $attributes->class('flex shrink-0 items-start justify-end gap-0.5') }} role="group" aria-label="{{ __('ui.actions') }}">
    {{ $slot }}
</div>

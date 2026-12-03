{{-- One record of an x-ui.list: primary cells form the card title, the default slot holds the secondary cells. --}}
@aware(['layout'])

<div {{ $attributes->class('vm-list__row') }} role="row">
    <div class="vm-list__group vm-list__group--primary" role="presentation">{{ $primary ?? '' }}</div>
    <div class="vm-list__group vm-list__group--secondary" role="presentation">{{ $slot }}</div>
    @if ($layout->actions)
        <div class="vm-list__actions" role="cell">{{ $actions ?? '' }}</div>
    @endif
</div>

{{-- A cell of an x-ui.list-row; its label comes from the list layout and shows on narrow cards. --}}
@aware(['layout'])
@props(['col'])

<div
    {{ $attributes->class('vm-list__cell') }}
    role="cell"
    data-label="{{ $layout->label($col) }}"
    data-align="{{ $layout->align($col) }}"
>{{ $slot }}</div>

{{--
  Responsive list driven by an App\Support\ListLayout (see WithResponsiveLists).
  Rows are cards by default; the inline container query switches them to a grid
  once every column fits, so the list never scrolls horizontally.
--}}
@props(['layout'])

@php
    $scope = '.vm-list[data-vm-list="'.$layout->name.'"]';
@endphp

<style>
    @container vm-list-{{ $layout->name }} (min-width: {{ $layout->wideFromRem() }}rem) {
        {!! $scope !!} .vm-list__grid { display: grid; grid-template-columns: var(--vm-list-grid); }
        {!! $scope !!} .vm-list__head,
        {!! $scope !!} .vm-list__body,
        {!! $scope !!} .vm-list__row { display: grid; grid-column: 1 / -1; grid-template-columns: subgrid; }
        {!! $scope !!} .vm-list__row { grid-template-areas: none; align-items: start; gap: 0; padding: 0; }
        {!! $scope !!} .vm-list__body > :not(.vm-list__row) { grid-column: 1 / -1; }
        {!! $scope !!} .vm-list__group { display: contents; }
        {!! $scope !!} .vm-list__cell { padding: 0.75rem; }
        {!! $scope !!} .vm-list__cell::before { content: none; }
        {!! $scope !!} .vm-list__cell[data-align="end"] { text-align: end; }
        {!! $scope !!} .vm-list__actions { grid-area: auto; padding: 0.5rem 0.75rem; }
        {!! $scope !!} .vm-list__row--head .vm-list__actions { padding-block: 0.75rem; }
    }
</style>

<div
    {{ $attributes->class('vm-list') }}
    data-vm-list="{{ $layout->name }}"
    data-actions="{{ $layout->actions ? '1' : '0' }}"
    style="container-name: vm-list-{{ $layout->name }}; --vm-list-grid: {{ $layout->gridTemplate() }};"
>
    <div class="vm-list__grid" role="table">
        <div class="vm-list__head" role="rowgroup">
            <div class="vm-list__row vm-list__row--head" role="row">
                @foreach ([$layout->primaryKeys(), $layout->secondaryKeys()] as $index => $keys)
                    <div @class(['vm-list__group', $index === 0 ? 'vm-list__group--primary' : 'vm-list__group--secondary']) role="presentation">
                        @foreach ($keys as $key)
                            <div class="vm-list__cell" role="columnheader" data-align="{{ $layout->align($key) }}">{{ $layout->label($key) }}</div>
                        @endforeach
                    </div>
                @endforeach
                @if ($layout->actions)
                    <div class="vm-list__actions" role="columnheader">{{ __('ui.actions') }}</div>
                @endif
            </div>
        </div>
        <div class="vm-list__body divide-y divide-gray-100 dark:divide-white/10" role="rowgroup">
            {{ $slot }}
        </div>
    </div>
</div>

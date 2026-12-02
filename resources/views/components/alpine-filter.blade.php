<div x-data="{ q: '', state: '' }" {{ $attributes->class('mt-6') }}>
    <x-ui.list-toolbar class="mt-0">
        <x-slot:tools>
            @isset($filter)
                <div class="list-filter-row__select">{{ $filter }}</div>
            @endisset
            <label @class(['list-filter-row__search' => isset($filter), 'block min-w-0 flex-1' => ! isset($filter)])>
                <span class="sr-only">{{ __('ui.search') }}</span>
                <x-ui.input type="search" x-model="q" placeholder="{{ __('ui.search') }}" />
            </label>
        </x-slot:tools>
    </x-ui.list-toolbar>
    <div class="mt-4">{{ $slot }}</div>
</div>

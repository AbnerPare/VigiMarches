<div {{ $attributes->class('mt-6 flex flex-wrap items-center gap-3') }}>
    @if (trim($slot) !== '')
        <div class="min-w-0 shrink-0">{{ $slot }}</div>
    @endif
    <div class="list-filter-row">
        {{ $tools }}
    </div>
</div>

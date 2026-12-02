@props(['paginator'])

@if ($paginator->hasPages())
    <div {{ $attributes->class('border-t border-gray-100 px-3 py-3 dark:border-white/10') }}>
        {{ $paginator->links(data: ['scrollTo' => false]) }}
    </div>
@endif

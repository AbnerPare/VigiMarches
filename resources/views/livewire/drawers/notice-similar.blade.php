<p class="text-gray-500">{{ __('drawer.similar_hint') }}</p>
<ul class="mt-3 divide-y divide-gray-100 dark:divide-white/10">
    @forelse ($similar as $close)
        <li class="py-2" wire:key="similar-{{ $close->id }}">
            <button type="button" class="vm-drawer__relation w-full text-left" wire:click="openNotice({{ $close->id }})">
                <span class="min-w-0 flex-1">
                    <span class="block font-medium text-gray-950 dark:text-white">{{ $close->object }}</span>
                    <span class="mt-0.5 block text-gray-500">
                        {{ collect([$close->authority, $close->published_on?->format('d/m/Y')])->filter()->implode(' · ') }}
                    </span>
                    <span class="mt-0.5 block text-xs text-gray-400">{{ __('drawer.similar_score', ['score' => \App\Services\Search\SemanticIndex::score($close->neighbor_distance)]) }}</span>
                </span>
                <x-ui.icon name="chevron-right" class="size-4 shrink-0 text-gray-400" />
            </button>
        </li>
    @empty
        <li class="py-2 text-gray-500">{{ __('drawer.similar_empty') }}</li>
    @endforelse
</ul>

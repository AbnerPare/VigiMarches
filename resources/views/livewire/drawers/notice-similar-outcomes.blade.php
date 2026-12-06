@php
    $inPlace ??= false;
    $openId ??= null;
@endphp
<p class="text-gray-500">{{ __('drawer.similar_outcomes_hint') }}</p>
<ul class="mt-3 divide-y divide-gray-100 dark:divide-white/10">
    @forelse ($outcomes as $outcome)
        <li class="py-2" wire:key="similar-outcome-{{ $outcome->id }}">
            @if ($inPlace)
                <button type="button" @class(['vm-drawer__relation w-full text-left', 'vm-drawer__relation--active' => $openId === $outcome->id]) wire:click="openNoticeRelated('outcome', {{ $outcome->id }})" aria-pressed="{{ $openId === $outcome->id ? 'true' : 'false' }}">
            @else
                <a class="vm-drawer__relation w-full text-left" href="{{ url('/resultats').'?'.http_build_query(['resultat' => $outcome->id]) }}" wire:navigate>
            @endif
                <span class="min-w-0 flex-1">
                    <span class="block font-medium text-gray-950 dark:text-white">{{ $outcome->object ?: __('ui.not_written') }}</span>
                    <span class="mt-0.5 block text-gray-500">
                        {{ collect([
                            $outcome->result ? __('drawer.outcome_results.'.$outcome->result) : null,
                            $outcome->winner_name,
                            $outcome->authority,
                            $outcome->published_on?->format('d/m/Y'),
                        ])->filter()->implode(' · ') }}
                    </span>
                    <span class="mt-0.5 block text-xs text-gray-400">{{ __('drawer.similar_score', ['score' => \App\Services\Search\SemanticIndex::score($outcome->neighbor_distance)]) }}</span>
                </span>
                <x-ui.icon name="chevron-right" class="size-4 shrink-0 text-gray-400" />
            @if ($inPlace)
                </button>
            @else
                </a>
            @endif
        </li>
    @empty
        <li class="py-2 text-gray-500">{{ __('drawer.similar_outcomes_empty') }}</li>
    @endforelse
</ul>

@php
    $inPlace ??= false;
    $openId ??= null;
@endphp
<p class="text-gray-500">{{ __('drawer.similar_responses_hint') }}</p>
<ul class="mt-3 divide-y divide-gray-100 dark:divide-white/10">
    @forelse ($responses as $response)
        <li class="py-2" wire:key="similar-response-{{ $response->id }}">
            @if ($inPlace)
                <button type="button" @class(['vm-drawer__relation w-full text-left', 'vm-drawer__relation--active' => $openId === $response->id]) wire:click="openNoticeRelated('response', {{ $response->id }})" aria-pressed="{{ $openId === $response->id ? 'true' : 'false' }}">
            @else
                <a class="vm-drawer__relation w-full text-left" href="{{ url('/reponses').'?'.http_build_query(['reponse' => $response->id]) }}" wire:navigate>
            @endif
                <span class="min-w-0 flex-1">
                    <span class="block font-medium text-gray-950 dark:text-white">{{ $response->title }}</span>
                    <span class="mt-0.5 block text-gray-500">
                        {{ collect([
                            $response->status === 'validee' ? __('drawer.response_validated') : __('drawer.response_proposed'),
                            $response->notice?->object,
                        ])->filter()->implode(' · ') }}
                    </span>
                    <span class="mt-0.5 block text-xs text-gray-400">{{ __('drawer.similar_score', ['score' => \App\Services\Search\SemanticIndex::score($response->neighbor_distance)]) }}</span>
                </span>
                <x-ui.icon name="chevron-right" class="size-4 shrink-0 text-gray-400" />
            @if ($inPlace)
                </button>
            @else
                </a>
            @endif
        </li>
    @empty
        <li class="py-2 text-gray-500">{{ __('drawer.similar_responses_empty') }}</li>
    @endforelse
</ul>

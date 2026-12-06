@php
    $statusLabel = ['retenu' => __('Retenu'), 'ecarte' => __('Écarté'), 'proposee' => __('Proposé')][$qualification?->status] ?? null;
@endphp

<x-ui.drawer-panel
    :title="__('drawer.qualification')"
    :subtitle="$statusLabel"
    close="$parent.toggleNoticeLinked('qualification')"
    data-drawer-related
>
    @if ($status)
        <p class="mb-4 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-800 dark:bg-white/5 dark:text-gray-200" role="status">{{ $status }}</p>
    @endif

    @if ($qualification)
        <dl class="grid grid-cols-2 gap-3 text-sm">
            <div class="rounded-lg bg-gray-50 px-3 py-2 dark:bg-white/5">
                <dt class="text-gray-500">{{ __('ui.score') }}</dt>
                <dd class="text-lg font-semibold tabular-nums text-gray-950 dark:text-white">{{ $qualification->score ?? __('Profil vide') }}</dd>
            </div>
            <div class="rounded-lg bg-gray-50 px-3 py-2 dark:bg-white/5">
                <dt class="text-gray-500">{{ __('screens.opportunity') }}</dt>
                <dd class="text-lg font-semibold tabular-nums text-gray-950 dark:text-white">{{ $qualification->opportunity ?? __('screens.unavailable') }}</dd>
            </div>
        </dl>
        <p class="mt-4 text-sm text-gray-700 dark:text-gray-300">{{ $qualification->justification }}</p>

        @can('qualification.valider')
            <div class="mt-6 flex flex-wrap gap-2">
                <button type="button" wire:click="decide('retenu')" wire:loading.attr="disabled" @class([
                    'inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gray-900',
                    'bg-green-600 text-white hover:bg-green-700' => $qualification->status !== 'retenu',
                    'bg-green-50 text-green-800 ring-1 ring-green-600/30 dark:bg-green-900/30 dark:text-green-200' => $qualification->status === 'retenu',
                ]) aria-pressed="{{ $qualification->status === 'retenu' ? 'true' : 'false' }}">
                    <x-ui.icon name="thumb-up" class="size-4" /> {{ __('screens.keep') }}
                </button>
                <button type="button" wire:click="decide('ecarte')" wire:loading.attr="disabled" @class([
                    'inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold shadow-sm ring-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gray-900',
                    'bg-white text-gray-800 ring-gray-950/10 hover:bg-gray-50 dark:bg-white/10 dark:text-gray-100 dark:ring-white/15' => $qualification->status !== 'ecarte',
                    'bg-gray-200 text-gray-900 ring-gray-950/20 dark:bg-white/20 dark:text-white' => $qualification->status === 'ecarte',
                ]) aria-pressed="{{ $qualification->status === 'ecarte' ? 'true' : 'false' }}">
                    <x-ui.icon name="x" class="size-4" /> {{ __('screens.drop') }}
                </button>
            </div>
        @endcan
    @else
        <p class="text-sm text-gray-500">{{ __('drawer.qualification_empty') }}</p>
        @can('qualification.ecrire')
            <button type="button" wire:click="score" wire:loading.attr="disabled" class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-gray-900 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gray-900 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-200">
                <x-ui.icon name="spark" class="size-4" /> {{ __('drawer.qualification_score') }}
            </button>
        @endcan
    @endif
</x-ui.drawer-panel>

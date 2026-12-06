@php
    use App\Support\DecisionLabels;

    $field = 'block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15';
@endphp

<x-ui.drawer-panel
    :title="__('drawer.decision')"
    :subtitle="$decision ? DecisionLabels::choice($decision->choice)[0] : __('drawer.decision_empty')"
    close="$parent.toggleNoticeLinked('decision')"
    save="save"
    :href="$decisionId ? url('/decision?decision='.$decisionId) : null"
    data-drawer-related
>
    <x-slot:actions>
        @if ($decisionId)
            @can('decision.supprimer')
                <button
                    type="button"
                    class="vm-drawer__icon-btn text-red-600 dark:text-red-400"
                    wire:click="delete"
                    data-vm-confirm="{{ __('confirm.delete_named', ['name' => __('drawer.decision')]) }}"
                    data-vm-confirm-title="{{ __('confirm.title') }}"
                    title="{{ __('confirm.delete') }}"
                    aria-label="{{ __('confirm.delete') }}"
                >
                    <x-ui.icon name="trash" class="size-5" />
                </button>
            @endcan
        @endif
    </x-slot:actions>

    @if ($status)
        <p class="mb-4 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-800 dark:bg-white/5 dark:text-gray-200" role="status">{{ $status }}</p>
    @endif

    @if ($reason = DecisionLabels::block($decision?->blocked_reason))
        <p class="mb-4 text-sm text-red-700 dark:text-red-400">{{ $reason }}</p>
    @endif

    <p class="text-sm text-gray-600 dark:text-gray-400">
        {{ __('Délai : :deadline', ['deadline' => $deadline ?: __('ui.not_written')]) }}@if (filled($deadlineTime)) · {{ $deadlineTime }}@endif.
        {{ __('Pièces déjà dans le coffre : :pieces', ['pieces' => $pieces->isEmpty() ? __('aucune.') : $pieces->join(', ').'.']) }}
    </p>

    <form class="mt-4 grid gap-3" wire:submit="save">
        <x-ui.field :label="__('Choix')">
            <select class="js-select2 {{ $field }}" wire:model="choice" required>
                @foreach (['repondre' => __('Répondre'), 'attendre' => __('Attendre'), 'renoncer' => __('Renoncer'), 'groupement' => __('Groupement'), 'sous_traitance' => __('Sous-traitance')] as $value => $label)
                    <option value="{{ $value }}" @selected($choice === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </x-ui.field>
        @error('choice') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <x-ui.field :label="__('Motif')">
            <textarea class="{{ $field }}" rows="2" wire:model="motive" required></textarea>
        </x-ui.field>
        @error('motive') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <x-ui.field :label="__('Intérêt')">
            <textarea class="{{ $field }}" rows="2" wire:model="interest"></textarea>
        </x-ui.field>
        <x-ui.field :label="__('Capacité')">
            <textarea class="{{ $field }}" rows="2" wire:model="capacity"></textarea>
        </x-ui.field>
        <x-ui.field :label="__('Pièces disponibles')">
            <textarea class="{{ $field }}" rows="2" wire:model="piecesNote"></textarea>
        </x-ui.field>
        <x-ui.field :label="__('Partenaires, y compris un groupement ou une sous-traitance')">
            <textarea class="{{ $field }}" rows="2" wire:model="partners"></textarea>
        </x-ui.field>
        <x-ui.field :label="__('Risques')">
            <textarea class="{{ $field }}" rows="2" wire:model="risks"></textarea>
        </x-ui.field>
        <x-ui.field :label="__('Personne qui décide')">
            <x-ui.input wire:model="authorName" required />
        </x-ui.field>
        @error('author_name') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
            <input type="checkbox" class="rounded border-gray-300 text-gray-900 focus:ring-gray-900 dark:border-white/20 dark:bg-gray-950" wire:model="direction">
            {{ __('La direction autorise deux réponses séparées') }}
        </label>
    </form>
</x-ui.drawer-panel>

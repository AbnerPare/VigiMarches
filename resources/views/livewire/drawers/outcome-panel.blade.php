@php
    $field = 'block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15';
@endphp

<x-ui.drawer-panel
    :title="__('drawer.outcome')"
    :subtitle="$outcome->object"
    :close="$close"
    save="save"
    :href="url('/resultats?resultat='.$outcome->id)"
    data-drawer-related
>
    @if ($status)
        <p class="mb-4 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-800 dark:bg-white/5 dark:text-gray-200" role="status">{{ $status }}</p>
    @endif

    <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
        {{ __('drawer.outcome_appeal') }} {{ $outcome->appeal_on?->format('d/m/Y') ?? __('drawer.outcome_appeal_unknown') }}
    </p>

    <form class="grid gap-3" wire:submit="save">
        <x-ui.field label="Objet">
            <input class="{{ $field }}" wire:model="object" required maxlength="180">
        </x-ui.field>
        @error('object') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <x-ui.field label="Autorité">
            <input class="{{ $field }}" wire:model="authority" maxlength="180">
        </x-ui.field>
        <x-ui.field label="Résultat">
            <select class="js-select2 {{ $field }}" wire:model="result">
                <option value="">{{ __('ui.not_written') }}</option>
                @foreach (['attribue', 'rejete', 'infructueux'] as $value)
                    <option value="{{ $value }}" @selected($result === $value)>{{ __('drawer.outcome_results.'.$value) }}</option>
                @endforeach
            </select>
        </x-ui.field>
        @error('result') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <x-ui.field label="Rang">
            <input class="{{ $field }}" type="number" min="1" wire:model="rank">
        </x-ui.field>
        <x-ui.field label="Motif">
            <textarea class="{{ $field }}" rows="2" wire:model="motive"></textarea>
        </x-ui.field>
        <x-ui.field label="Date de publication">
            <input class="{{ $field }}" type="date" wire:model="publishedOn">
        </x-ui.field>
        <x-ui.field label="Attributaire écrit">
            <input class="{{ $field }}" wire:model="winnerName" maxlength="180">
        </x-ui.field>
        <x-ui.field label="Texte source">
            <textarea class="{{ $field }}" rows="3" wire:model="sourceText"></textarea>
        </x-ui.field>
    </form>
</x-ui.drawer-panel>

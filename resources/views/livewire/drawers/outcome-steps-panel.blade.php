@php
    $field = 'block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15';
    $kindLabels = ['contrat' => 'Contrat', 'ordre' => 'Ordre de service', 'livrable' => 'Livrable', 'reception' => 'Réception', 'facture' => 'Facture', 'paiement' => 'Paiement'];
@endphp

<x-ui.drawer-panel
    :title="__('drawer.steps')"
    :subtitle="$showForm ? ($editingId ? $title : __('screens.save_a_step')) : null"
    :close="$close"
    :save="$showForm ? 'save' : null"
    :href="$editingId ? url('/execution?etape='.$editingId) : null"
    data-drawer-related
>
    <x-slot:actions>
        @if (! $showForm)
            <button type="button" class="vm-drawer__icon-btn" wire:click="create" title="{{ __('screens.save_a_step') }}" aria-label="{{ __('screens.save_a_step') }}">
                <x-ui.icon name="plus" />
            </button>
        @elseif ($editingId)
            @can('execution.supprimer')
                <button type="button" class="vm-drawer__icon-btn" wire:click="delete({{ $editingId }})" title="{{ __('confirm.delete') }}" aria-label="{{ __('confirm.delete') }}" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $title]) }}" data-vm-confirm-title="{{ __('confirm.title') }}">
                    <x-ui.icon name="trash" />
                </button>
            @endcan
        @endif
    </x-slot:actions>

    @if ($status)
        <p class="mb-4 rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-800 dark:bg-white/5 dark:text-gray-200" role="status">{{ $status }}</p>
    @endif

    @if ($showForm)
        <form class="grid gap-3" wire:submit="save">
            <x-ui.field label="Titre">
                <input class="{{ $field }}" wire:model="title" required maxlength="180">
            </x-ui.field>
            @error('title') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            <x-ui.field label="Étape">
                <select class="js-select2 {{ $field }}" wire:model="kind" required>
                    @foreach ($kindLabels as $value => $label)
                        <option value="{{ $value }}" @selected($kind === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-ui.field>
            @error('kind') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            <x-ui.field label="Échéance">
                <input class="{{ $field }}" type="date" wire:model="dueOn">
            </x-ui.field>
            <x-ui.field label="Montant">
                <input class="{{ $field }}" type="number" min="0" wire:model="amount">
            </x-ui.field>
            @error('amount') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            <x-ui.field label="Note">
                <textarea class="{{ $field }}" rows="2" wire:model="note"></textarea>
            </x-ui.field>
            <x-ui.field label="Fait le">
                <input class="{{ $field }}" type="date" wire:model="doneOn">
            </x-ui.field>
            <button type="button" class="justify-self-start text-sm font-medium text-gray-600 hover:underline dark:text-gray-300" wire:click="cancel">{{ __('drawer.back_to_list') }}</button>
        </form>
    @else
        <ul class="divide-y divide-gray-100 dark:divide-white/10">
            @forelse ($steps as $step)
                <li class="py-2" wire:key="panel-step-{{ $step->id }}">
                    <button type="button" class="vm-drawer__relation w-full text-left" wire:click="edit({{ $step->id }})">
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium text-gray-950 dark:text-white">{{ $step->title }}</span>
                            <span class="mt-0.5 flex flex-wrap items-center gap-2 text-gray-500">
                                {{ $kindLabels[$step->kind] ?? $step->kind }}
                                · {{ $step->due_on?->format('d/m/Y') ?? __('ui.not_written') }}
                                @if ($step->done_on)
                                    <x-ui.badge tone="success">{{ __('drawer.step_done', ['date' => $step->done_on->format('d/m/Y')]) }}</x-ui.badge>
                                @endif
                            </span>
                        </span>
                        <x-ui.icon name="chevron-right" class="size-4 shrink-0 text-gray-400" />
                    </button>
                </li>
            @empty
                <li class="py-2 text-gray-500">{{ __('drawer.steps_empty') }}</li>
            @endforelse
        </ul>
    @endif
</x-ui.drawer-panel>

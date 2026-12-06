<div x-data="{ formOpen: false }">
    <x-ui.page-header heading="{{ __('nav.execution') }}">
        <x-slot:actions>
            @can('execution.ecrire')
                <x-ui.icon-button tooltip="{{ __('screens.save_a_step') }}" wire:click="create">
                    <x-ui.icon name="plus" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Contrat, ordre de service, livrable, réception, facture et paiement. Une facture de Filinfo porte « TVA non applicable ». Les montants sont ceux que vous saisissez.</p>
    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif
    @if ($drawer)
        <x-ui.drawer :title="$editingId ? __('screens.edit') : __('screens.save_a_step')" :subtitle="$title" close="$wire.closeDrawer()" save="save" save-key="execution" :panels="1 + count($linked)">
            <x-slot:linked>
                @if (in_array('outcome', $linked, true) && $linkedOutcome && auth()->user()->can('resultats.ecrire'))
                    <livewire:drawers.outcome-panel :outcome-id="$linkedOutcome->id" close="$parent.closeLinked('outcome')" wire:key="execution-outcome-{{ $linkedOutcome->id }}" />
                @elseif (in_array('outcome', $linked, true) && $linkedOutcome)
                    <x-ui.drawer-panel :title="__('screens.save_an_outcome')" :subtitle="$linkedOutcome->object" close="closeLinked('outcome')" :href="url('/resultats?resultat='.$linkedOutcome->id)">
                        <p class="text-sm">{{ $linkedOutcome->result ?: __('ui.not_written') }}</p>
                        <p class="mt-2 text-sm text-gray-500">{{ $linkedOutcome->winner_name ?: __('ui.not_written') }}</p>
                    </x-ui.drawer-panel>
                @endif
            </x-slot:linked>
            <x-slot:rail>
                @if ($linkedOutcome)
                    <x-ui.drawer-rail-button icon="document" :label="__('screens.save_an_outcome')" :active="in_array('outcome', $linked, true)" wire:click="toggleLinked('outcome')" />
                @endif
                @if ($editingId)
                    @can('execution.supprimer')
                        <x-ui.drawer-rail-divider />
                        <x-ui.drawer-rail-button icon="trash" tone="danger" :label="__('confirm.delete')" wire:click="delete({{ $editingId }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $title]) }}" data-vm-confirm-title="{{ __('confirm.title') }}" />
                    @endcan
                @endif
            </x-slot:rail>
        <form id="execution-form" class="grid gap-4" wire:submit="save">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Résultat attribué
                <select class="js-select2 mt-1 block w-full" wire:model="outcomeId">
                    <option value="">Aucun</option>
                    @foreach ($outcomes as $outcome)
                        <option value="{{ $outcome->id }}">{{ $outcome->object }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Titre <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="title" required></label>
            @error('title') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Étape
                <select class="js-select2 mt-1 block w-full" wire:model="kind">
                    <option value="contrat">Contrat</option>
                    <option value="ordre">Ordre de service</option>
                    <option value="livrable">Livrable</option>
                    <option value="reception">Réception</option>
                    <option value="facture">Facture</option>
                    <option value="paiement">Paiement</option>
                </select>
            </label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Échéance <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" type="date" wire:model="dueOn"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Montant <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" type="number" min="0" wire:model="amount"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Note <textarea class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="2" wire:model="note"></textarea></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Fait le <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" type="date" wire:model="doneOn"></label>
        </form>
        </x-ui.drawer>
    @endif
    <x-alpine-filter class="mt-6">
        <x-slot:filter>
            <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="state = $event.target.value">
                <option value="">Toutes les étapes</option>
                <option value="contrat">Contrat</option>
                <option value="ordre">Ordre de service</option>
                <option value="livrable">Livrable</option>
                <option value="reception">Réception</option>
                <option value="facture">Facture</option>
                <option value="paiement">Paiement</option>
            </select>
        </x-slot:filter>
        <ul class="space-y-2 text-sm">
            @forelse ($events as $event)
                <li class="flex items-start justify-between gap-3 rounded border border-zinc-200 bg-white px-4 py-3" wire:key="event-{{ $event->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!state || state === '{{ $event->kind }}')">
                    <div class="min-w-0 flex-1">
                        <button type="button" class="font-medium hover:underline" wire:click="edit({{ $event->id }})">{{ $event->title }}</button>
                        <div class="mt-1 text-zinc-600">{{ $event->kind }} {{ $event->note }}</div>
                    </div>
                    <x-ui.row-actions>
                        @can('execution.ecrire')
                            <x-ui.icon-button tooltip="{{ __('screens.edit') }}" wire:click="edit({{ $event->id }})">
                                <x-ui.icon name="pencil" />
                            </x-ui.icon-button>
                        @endcan
                        @can('execution.supprimer')
                            <x-ui.icon-button tone="danger" tooltip="{{ __('confirm.delete') }}" wire:click="delete({{ $event->id }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $event->title]) }}" data-vm-confirm-title="{{ __('confirm.title') }}">
                                <x-ui.icon name="trash" />
                            </x-ui.icon-button>
                        @endcan
                    </x-ui.row-actions>
                </li>
            @empty
                <li class="text-zinc-600">Aucune étape.</li>
            @endforelse
        </ul>
        <x-ui.pagination :paginator="$events" class="mt-4 border-t-0 px-0" />
    </x-alpine-filter>
</div>

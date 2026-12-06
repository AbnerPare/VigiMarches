<div x-data="{ formOpen: false }">
    <x-ui.page-header heading="{{ __('nav.concurrents') }}">
        <x-slot:actions>
            @can('concurrents.ecrire')
                <x-ui.icon-button tooltip="{{ __('screens.save_a_participation') }}" wire:click="create">
                    <x-ui.icon name="plus" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">
        Nombre de candidats non écrit dans les avis lus.
        <a href="{{ url('/opportunites') }}" class="font-medium underline">Les marchés peu concurrentiels</a>
        sont calculés à partir des participations et des résultats enregistrés.
        Une conclusion n’apparaît qu’à partir de trois participations enregistrées.
    </p>
    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif
    @if ($drawer)
        <x-ui.drawer :title="$editingId ? __('screens.edit') : __('screens.save_a_participation')" :subtitle="$name" close="$wire.closeDrawer()" save="save" save-key="concurrents" :panels="1 + count($linked)">
            <x-slot:linked>
                @if (in_array('participations', $linked, true))
                    <x-ui.drawer-panel :title="__('drawer.participations')" close="closeLinked('participations')">
                        @forelse ($editingParticipations as $participation)
                            <div class="flex items-start justify-between gap-2 border-b border-gray-100 py-2 text-sm dark:border-white/10">
                                <button type="button" class="text-left hover:underline" wire:click="editParticipation({{ $participation->id }})">{{ $participation->object }}</button>
                                @can('concurrents.supprimer')
                                    <button type="button" class="text-red-700" wire:click="deleteParticipation({{ $participation->id }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $participation->object]) }}" data-vm-confirm-title="{{ __('confirm.title') }}">{{ __('confirm.delete') }}</button>
                                @endcan
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">Aucune participation.</p>
                        @endforelse
                    </x-ui.drawer-panel>
                @endif
            </x-slot:linked>
            <x-slot:rail>
                @if ($editingId)
                    <x-ui.drawer-rail-button icon="users" :label="__('drawer.participations')" :count="$editingParticipations->count()" :active="in_array('participations', $linked, true)" wire:click="toggleLinked('participations')" />
                    @can('concurrents.supprimer')
                        <x-ui.drawer-rail-divider />
                        <x-ui.drawer-rail-button icon="trash" tone="danger" :label="__('confirm.delete')" wire:click="delete({{ $editingId }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $name]) }}" data-vm-confirm-title="{{ __('confirm.title') }}" />
                    @endcan
                @endif
            </x-slot:rail>
        <form id="competitor-form" class="grid gap-4" wire:submit="save">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Concurrent <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="name" required></label>
            @error('name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Autorité <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="authority"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Objet publié <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="object" required></label>
            @error('object') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Lot <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="lot"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Montant prévisionnel lu <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" type="number" min="0" wire:model="forecastAmount"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Montant lu <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" type="number" min="0" wire:model="readAmount"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Montant corrigé <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" type="number" min="0" wire:model="correctedAmount"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Rang <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" type="number" min="1" wire:model="rank"></label>
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200"><input type="checkbox" class="rounded border-gray-300 text-green-700 focus:ring-green-700 dark:border-white/20 dark:bg-gray-950" wire:model="won"> Attribué, si c’est écrit</label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Motif <textarea class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="2" wire:model="motive"></textarea></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Groupement <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="grouping"></label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Source <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="sourceNote"></label>
        </form>
        </x-ui.drawer>
    @endif
    <x-alpine-filter class="mt-6">
        <x-slot:filter>
            <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="state = $event.target.value">
                <option value="">Tous les concurrents</option>
                <option value="gains">Avec des gains</option>
                <option value="sans">Sans gain</option>
            </select>
        </x-slot:filter>
        <ul class="space-y-2 text-sm">
            @forelse ($competitors as $row)
                <li class="flex items-start justify-between gap-3 rounded border border-zinc-200 bg-white px-4 py-3" wire:key="competitor-{{ $row['model']->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!state || (state === 'gains' ? {{ $row['wins'] > 0 ? 'true' : 'false' }} : {{ $row['wins'] > 0 ? 'false' : 'true' }}))">
                    <div class="min-w-0 flex-1">
                        <button type="button" class="font-medium hover:underline" wire:click="edit({{ $row['model']->id }})">{{ $row['model']->name }}</button>
                        <div class="mt-1 text-zinc-600">{{ $row['wins'] }} gain(s), {{ $row['total'] }} participation(s). {{ $row['conclusion'] }}</div>
                    </div>
                    <x-ui.row-actions>
                        @can('concurrents.ecrire')
                            <x-ui.icon-button tooltip="{{ __('screens.edit') }}" wire:click="edit({{ $row['model']->id }})">
                                <x-ui.icon name="pencil" />
                            </x-ui.icon-button>
                        @endcan
                        @can('concurrents.supprimer')
                            <x-ui.icon-button tone="danger" tooltip="{{ __('confirm.delete') }}" wire:click="delete({{ $row['model']->id }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $row['model']->name]) }}" data-vm-confirm-title="{{ __('confirm.title') }}">
                                <x-ui.icon name="trash" />
                            </x-ui.icon-button>
                        @endcan
                    </x-ui.row-actions>
                </li>
            @empty
                <li class="text-zinc-600">Aucune participation enregistrée.</li>
            @endforelse
        </ul>
        <x-ui.pagination :paginator="$competitors" class="mt-4 border-t-0 px-0" />
    </x-alpine-filter>
</div>

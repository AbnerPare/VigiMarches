<div>
    <x-ui.page-header heading="{{ __('nav.acheteurs') }}">
        <x-slot:actions>
            @can('acheteurs.ecrire')
                <x-ui.icon-button tooltip="{{ __('screens.sync_buyers') }}" wire:click="sync" wire:loading.attr="disabled" wire:target="sync">
                    <x-ui.icon name="refresh" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Le nom vient de l’autorité écrite dans l’avis. Le téléphone n’est recopié que s’il est déjà présent. Les lieux de retrait et de dépôt vides sont complétés depuis l’avis.</p>
    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif
    <x-alpine-filter class="mt-6">
        <x-slot:filter>
            <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="state = $event.target.value">
                <option value="">Tous les acheteurs</option>
                <option value="relation">Avec une relation</option>
                <option value="sans">Sans relation</option>
            </select>
        </x-slot:filter>
        <ul class="space-y-2 text-sm">
            @forelse ($buyers as $row)
                <li class="rounded border border-zinc-200 bg-white px-4 py-3" wire:key="buyer-{{ $row->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!state || (state === 'relation' ? {{ $row->contacts_count > 0 ? 'true' : 'false' }} : {{ $row->contacts_count > 0 ? 'false' : 'true' }}))">
                    <button type="button" class="text-left font-medium hover:underline" wire:click="edit({{ $row->id }})">{{ $row->name }}</button>
                    <div class="mt-1 text-zinc-600">
                        Téléphone : {{ $row->phone ?: 'non écrit' }}.
                        Retrait : {{ $row->withdrawal_place ?: 'non écrit' }}.
                        Dépôt : {{ $row->submission_place ?: 'non écrit' }}.
                        {{ $row->contacts_count }} relation(s).
                    </div>
                </li>
            @empty
                <li class="text-zinc-600">Aucun acheteur.</li>
            @endforelse
        </ul>
        <x-ui.pagination :paginator="$buyers" class="mt-4 border-t-0 px-0" />
    </x-alpine-filter>

    @if ($drawer && $buyer)
        <x-ui.drawer :title="$buyer->name" :subtitle="__('screens.note_a_relation')" close="$wire.closeDrawer()" save="save" save-key="acheteurs" :panels="1 + count($linked)">
            <x-slot:linked>
                @if (in_array('contacts', $linked, true))
                    <x-ui.drawer-panel :title="__('drawer.contacts')" close="closeLinked('contacts')">
                        @forelse ($contacts as $contact)
                            <div class="flex items-start justify-between gap-2 border-b border-gray-100 py-2 text-sm dark:border-white/10">
                                <div>
                                    <div class="font-medium">{{ $contact->kind }}</div>
                                    <p>{{ $contact->note }}</p>
                                </div>
                                @can('acheteurs.supprimer')
                                    <button type="button" class="text-red-700" wire:click="deleteTouch({{ $contact->id }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $contact->note]) }}" data-vm-confirm-title="{{ __('confirm.title') }}">{{ __('confirm.delete') }}</button>
                                @endcan
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">Aucune relation.</p>
                        @endforelse
                    </x-ui.drawer-panel>
                @endif
            </x-slot:linked>
            <x-slot:rail>
                <x-ui.drawer-rail-button icon="users" :label="__('drawer.contacts')" :count="$contacts->count()" :active="in_array('contacts', $linked, true)" wire:click="toggleLinked('contacts')" />
            </x-slot:rail>
            <form id="buyer-touch-form" class="grid gap-4" wire:submit="save">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Téléphone : {{ $buyer->phone ?: __('ui.not_written') }}.
                    Retrait : {{ $buyer->withdrawal_place ?: __('ui.not_written') }}.
                    Dépôt : {{ $buyer->submission_place ?: __('ui.not_written') }}.
                </p>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Relation
                    <select class="js-select2 mt-1 block w-full" wire:model="kind">
                        <option value="contact">Contact</option>
                        <option value="rendez_vous">Rendez-vous</option>
                        <option value="presentation">Présentation</option>
                        <option value="echange">Échange</option>
                    </select>
                </label>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Note
                    <textarea class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="3" wire:model="note" required></textarea>
                </label>
                @error('note') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Date
                    <input type="date" class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="happenedOn">
                </label>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Personne
                    <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="ownerName">
                </label>
            </form>
        </x-ui.drawer>
    @endif
</div>

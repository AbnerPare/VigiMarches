<div>
    <x-ui.page-header heading="{{ __('nav.abonnes') }}">
        <x-slot:actions>
            @can('abonnes.ecrire')
                <x-ui.icon-button tooltip="{{ __('screens.save_a_subscriber') }}" wire:click="create">
                    <x-ui.icon name="plus" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">
        Un abonné reste en attente tant qu’il n’est pas validé. L’alerte ne contient que l’objet et la date limite.
        Le paiement mobile n’est pas configuré. Aucun envoi ne part sans une seconde validation, et aucun canal d’envoi n’est branché.
    </p>
    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif
    <x-alpine-filter class="mt-6">
        <x-slot:filter>
            <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="state = $event.target.value">
                <option value="">{{ __('ui.all_statuses') }}</option>
                <option value="attente">En attente</option>
                <option value="valide">Validé</option>
            </select>
        </x-slot:filter>
        <div class="space-y-4">
        @foreach ($subscribers as $row)
            <article class="flex items-start justify-between gap-3 rounded border border-zinc-200 bg-white px-4 py-3 text-sm" wire:key="subscriber-{{ $row->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!state || state === '{{ $row->status === 'valide' ? 'valide' : 'attente' }}')">
                <div class="min-w-0 flex-1">
                    <button type="button" class="text-left font-medium hover:underline" wire:click="edit({{ $row->id }})">{{ $row->name }} — {{ $row->status === 'valide' ? 'Validé' : 'En attente' }}</button>
                    <p class="mt-1 text-zinc-600">{{ $row->alerts->count() }} alerte(s).</p>
                </div>
                <x-ui.row-actions>
                    @if ($row->status !== 'valide')
                        @can('abonnes.valider')
                            <x-ui.icon-button tooltip="{{ __('screens.validate_subscriber') }}" wire:click="validateSubscriber({{ $row->id }})" wire:loading.attr="disabled">
                                <x-ui.icon name="check" />
                            </x-ui.icon-button>
                        @endcan
                    @endif
                    @can('abonnes.ecrire')
                        <x-ui.icon-button tooltip="{{ __('screens.edit') }}" wire:click="edit({{ $row->id }})">
                            <x-ui.icon name="pencil" />
                        </x-ui.icon-button>
                    @endcan
                    @can('abonnes.supprimer')
                        <x-ui.icon-button tone="danger" tooltip="{{ __('confirm.delete') }}" wire:click="delete({{ $row->id }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $row->name]) }}" data-vm-confirm-title="{{ __('confirm.title') }}">
                            <x-ui.icon name="trash" />
                        </x-ui.icon-button>
                    @endcan
                </x-ui.row-actions>
            </article>
        @endforeach
        <x-ui.pagination :paginator="$subscribers" class="border-t-0 px-0" />
        </div>
    </x-alpine-filter>

    @if ($drawer)
        <x-ui.drawer :title="$editingId ? __('screens.edit') : __('screens.save_a_subscriber')" :subtitle="$name" close="$wire.closeDrawer()" save="save" save-key="abonnes" :panels="1 + count($linked)">
            <x-slot:linked>
                @if (in_array('alerts', $linked, true) && $subscriber)
                    <x-ui.drawer-panel :title="__('drawer.alerts')" close="closeLinked('alerts')">
                        @if ($subscriber->status === 'valide')
                            <form class="grid gap-2" wire:submit="prepareAlert">
                                <label class="block text-sm font-medium">Avis
                                    <select class="js-select2 mt-1 block w-full" wire:model="noticeId">
                                        <option value="">Choisir un avis</option>
                                        @foreach ($notices as $notice)
                                            <option value="{{ $notice->id }}">{{ $notice->object }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                @error('notice_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                                <button type="submit" class="text-sm font-medium text-gray-900 underline dark:text-white">{{ __('screens.prepare_alert') }}</button>
                            </form>
                        @else
                            <p class="text-sm text-gray-500">L’abonné n’est pas validé. Aucune alerte n’est préparée.</p>
                        @endif
                        @foreach ($alerts as $alert)
                            <div class="mt-3 flex items-start justify-between gap-2 border-t border-gray-100 pt-3 text-sm dark:border-white/10">
                                <div>
                                    @can('avis.lire')
                                        <button type="button" class="text-left hover:underline" wire:click="showNotice({{ $alert->notice_id }})">{{ $alert->body }}</button>
                                    @else
                                        <span>{{ $alert->body }}</span>
                                    @endcan
                                    <p class="text-gray-500">{{ $alert->status === 'validee_non_envoyee' ? 'Validée, non envoyée' : 'En attente' }}</p>
                                </div>
                                <div class="flex shrink-0 gap-2">
                                    @if ($alert->status === 'en_attente')
                                        @can('abonnes.valider')
                                            <button type="button" class="underline" wire:click="releaseAlert({{ $alert->id }})">{{ __('screens.validate_alert') }}</button>
                                        @endcan
                                    @endif
                                    @can('abonnes.supprimer')
                                        <button type="button" class="text-red-700" wire:click="deleteAlert({{ $alert->id }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => 'alerte']) }}" data-vm-confirm-title="{{ __('confirm.title') }}">{{ __('confirm.delete') }}</button>
                                    @endcan
                                </div>
                            </div>
                        @endforeach
                    </x-ui.drawer-panel>
                @endif
            </x-slot:linked>
            <x-slot:rail>
                @if ($editingId && $subscriber)
                    <x-ui.drawer-rail-button icon="bell" :label="__('drawer.alerts')" :count="$alerts->count()" :active="in_array('alerts', $linked, true)" wire:click="toggleLinked('alerts')" />
                    @if ($subscriber->status !== 'valide')
                        @can('abonnes.valider')
                            <x-ui.drawer-rail-button icon="check" :label="__('screens.validate_subscriber')" wire:click="validateSubscriber({{ $subscriber->id }})" />
                        @endcan
                    @endif
                    @can('abonnes.supprimer')
                        <x-ui.drawer-rail-divider />
                        <x-ui.drawer-rail-button icon="trash" tone="danger" :label="__('confirm.delete')" wire:click="delete({{ $subscriber->id }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $name]) }}" data-vm-confirm-title="{{ __('confirm.title') }}" />
                    @endcan
                @endif
            </x-slot:rail>
            <form id="subscriber-form" class="grid gap-4" wire:submit="save">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Nom <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="name" required></label>
                @error('name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Courriel <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" type="email" wire:model="email" required></label>
                @error('email') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Téléphone <input class="mt-1 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm font-normal text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="phone"></label>
                <x-ui.tag-input label="Domaines" placeholder="Ajouter un domaine" wire:model="domains" />
                <x-ui.tag-input label="Régions" placeholder="Ajouter une région" wire:model="regions" />
                <p class="text-sm text-gray-500" data-drawer-search-ignore>Paiement mobile non configuré.</p>
            </form>
        </x-ui.drawer>
    @endif
</div>

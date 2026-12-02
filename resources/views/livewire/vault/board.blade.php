@php
    use App\Support\VaultLabels;
@endphp

<div x-data="{ q: '', section: 'records', kind: '' }">
    <x-ui.page-header heading="{{ __('nav.coffre') }}" :badge="__('ui.files_count', ['count' => $recordCount])">
        <x-slot:actions>
            @can('coffre.ecrire')
                <span x-show="section === 'tax'" x-cloak class="inline-flex">
                    <x-ui.icon-button type="submit" form="tax-form" tooltip="{{ __('screens.save_tax') }}" wire:loading.attr="disabled" wire:target="saveTax">
                        <x-ui.icon name="check" />
                    </x-ui.icon-button>
                </span>
                <x-ui.icon-button tooltip="{{ __('screens.add_to_vault') }}" wire:click="create">
                    <x-ui.icon name="plus" />
                </x-ui.icon-button>
                <x-ui.icon-button tooltip="{{ __('screens.tax') }}" x-on:click="section = 'tax'" x-bind:class="section === 'tax' ? 'bg-gray-100 text-gray-900 dark:bg-white/10 dark:text-white' : ''">
                    <x-ui.icon name="pencil" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        Le coffre de {{ $company->name }} : pièces administratives, références, attestations de bonne fin, CV, moyens, grille tarifaire et textes types.
        {{ __('screens.vault_days') }}
        La grille tarifaire est celle saisie pour l’entreprise. Les montants ne sont pas inventés.
        Les textes types restent tels qu’ils sont écrits et ne servent pas à entraîner un modèle.
        {{ __('screens.vault_tax') }}
    </p>

    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif

    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Pièces" :value="$pieceCount" />
        <x-ui.stat label="Références" :value="$referenceCount" />
        <x-ui.stat label="Lignes tarifaires" :value="$tariffCount" />
        <x-ui.stat label="À échéance" :value="$expiringCount" />
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg bg-white p-1 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" role="tablist">
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'records'" :class="section === 'records' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'records'">Fiches</button>
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'reminders'" :class="section === 'reminders' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'reminders'">Rappels</button>
            @can('coffre.ecrire')
                <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'tax'" :class="section === 'tax' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'tax'">Fiscalité</button>
            @endcan
        </div>
        <div class="list-filter-row" x-show="section === 'records'" x-cloak>
            <label class="list-filter-row__select">
                <span class="sr-only">Type</span>
                <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="kind = $event.target.value">
                    <option value="">{{ __('ui.all_types') }}</option>
                    <option value="piece">Pièce administrative</option>
                    <option value="reference">Référence</option>
                    <option value="attestation">Attestation de bonne fin</option>
                    <option value="cv">CV</option>
                    <option value="moyen">Moyen</option>
                    <option value="tarif">Ligne tarifaire</option>
                    <option value="texte">Texte type</option>
                </select>
            </label>
            <label class="list-filter-row__search">
                <span class="sr-only">{{ __('ui.search') }}</span>
                <x-ui.input type="search" x-model="q" placeholder="{{ __('ui.search') }}" />
            </label>
        </div>
    </div>

    <x-ui.panel class="mt-4" flush x-show="section === 'records'" x-cloak>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[52rem] text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-3">Élément</th>
                        <th class="px-3 py-3">{{ __('ui.type') }}</th>
                        <th class="px-3 py-3">Montant</th>
                        <th class="px-3 py-3">Échéance</th>
                        <th class="px-3 py-3 text-right">{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($items as $item)
                        @php
                            [$kindLabel, $kindTone] = VaultLabels::kind($item->kind);
                            $expiry = $item->expires_on?->toDateString();
                            $past = $expiry !== null && $expiry < $today;
                            $soon = $item->kind === 'piece' && $expiry !== null && $expiry >= $today && $expiry <= $soonLimit;
                        @endphp
                        <tr class="align-top" wire:key="vault-{{ $item->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!kind || kind === '{{ $item->kind }}')">
                            <td class="px-3 py-3">
                                <div class="font-medium text-gray-950 dark:text-white">
                                    @can('coffre.ecrire')
                                        <button type="button" class="font-medium hover:underline" wire:click="edit({{ $item->id }})">{{ $item->label }}</button>
                                    @else
                                        {{ $item->label }}
                                    @endcan
                                </div>
                                @if (filled($item->detail))
                                    <div class="mt-1 text-gray-500">{{ $item->detail }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3"><x-ui.badge :tone="$kindTone">{{ $kindLabel }}</x-ui.badge></td>
                            <td class="px-3 py-3">{{ $item->kind === 'tarif' && $item->amount !== null ? number_format($item->amount, 0, ',', ' ').' FCFA' : __('ui.not_written') }}</td>
                            <td class="px-3 py-3">
                                @if ($expiry === null)
                                    {{ __('ui.not_written') }}
                                @else
                                    <div>{{ $item->expires_on->locale('fr')->isoFormat('D MMMM YYYY') }}</div>
                                    @if ($past)
                                        <x-ui.badge tone="danger">Expiré</x-ui.badge>
                                    @elseif ($soon)
                                        <x-ui.badge tone="warning">À échéance</x-ui.badge>
                                    @endif
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex justify-end gap-1">
                                    @can('coffre.ecrire')
                                        <x-ui.icon-button tooltip="{{ __('screens.edit') }}" wire:click="edit({{ $item->id }})">
                                            <x-ui.icon name="pencil" />
                                        </x-ui.icon-button>
                                    @endcan
                                    @if (filled($item->file_path))
                                        <x-ui.icon-button tooltip="{{ __('screens.download_file') }}" href="{{ url('/coffre/'.$item->id.'/fichier') }}">
                                            <x-ui.icon name="download" />
                                        </x-ui.icon-button>
                                    @endif
                                    @can('coffre.supprimer')
                                        <x-ui.icon-button tone="danger" tooltip="{{ __('confirm.delete') }}" wire:click="delete({{ $item->id }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $item->label]) }}" data-vm-confirm-title="{{ __('confirm.title') }}">
                                            <x-ui.icon name="trash" />
                                        </x-ui.icon-button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-3 py-8 text-sm text-gray-500" colspan="5">Le coffre est vide. Les pièces, références, CV, moyens, lignes tarifaires et textes types s’ajoutent ici.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$items" />
    </x-ui.panel>

    <x-ui.panel class="mt-4" flush x-show="section === 'reminders'" x-cloak>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[40rem] text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-3">Pièce</th>
                        <th class="px-3 py-3">Échéance</th>
                        <th class="px-3 py-3">{{ __('ui.status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($reminders as $reminder)
                        <tr class="align-top" wire:key="reminder-{{ $reminder->id }}" x-show="!q || $el.innerText.toLowerCase().includes(q.toLowerCase())">
                            <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $reminder->item->label }}</td>
                            <td class="px-3 py-3">{{ $reminder->item->expires_on?->locale('fr')->isoFormat('D MMMM YYYY') ?? __('ui.not_written') }}</td>
                            <td class="px-3 py-3">{{ VaultLabels::reminder($reminder->status) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-3 py-8 text-sm text-gray-500" colspan="3">Aucun rappel pour cette date. Une pièce est signalée 30 jours avant la date d’échéance écrite.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$reminders" />
    </x-ui.panel>

    @can('coffre.ecrire')
        @if ($drawer)
            <x-ui.drawer
                wire:key="vault-drawer-{{ $editingId ?? 'new' }}"
                :title="$editingId ? __('screens.edit') : __('screens.add_item')"
                :subtitle="$label"
                close="$wire.closeDrawer()"
                save="save"
                save-key="coffre"
                :panels="1 + count($linked)"
            >
                <x-slot:linked>
                    @if (in_array('reminders', $linked, true))
                        <x-ui.drawer-panel :title="__('drawer.reminders')" close="closeLinked('reminders')">
                            @forelse ($itemReminders as $reminder)
                                <p class="border-b border-gray-100 py-2 text-sm dark:border-white/10">{{ $reminder->remind_on?->locale('fr')->isoFormat('D MMMM YYYY') }} — {{ \App\Support\VaultLabels::reminder($reminder->status) }}</p>
                            @empty
                                <p class="text-sm text-gray-500">Aucun rappel pour cette pièce.</p>
                            @endforelse
                        </x-ui.drawer-panel>
                    @endif
                </x-slot:linked>
                <x-slot:rail>
                    @if ($editingId)
                        <x-ui.drawer-rail-button icon="bell" :label="__('drawer.reminders')" :count="$itemReminders->count()" :active="in_array('reminders', $linked, true)" wire:click="toggleLinked('reminders')" />
                        @can('coffre.supprimer')
                            <x-ui.drawer-rail-divider />
                            <x-ui.drawer-rail-button icon="trash" tone="danger" :label="__('confirm.delete')" wire:click="delete({{ $editingId }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $label]) }}" data-vm-confirm-title="{{ __('confirm.title') }}" />
                        @endcan
                    @endif
                </x-slot:rail>
                <form id="vault-form" class="grid gap-4" wire:submit="save">
                    <x-ui.field label="Type">
                        <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="kind">
                            <option value="piece">Pièce administrative</option>
                            <option value="reference">Référence</option>
                            <option value="attestation">Attestation de bonne fin</option>
                            <option value="cv">CV</option>
                            <option value="moyen">Moyen</option>
                            <option value="tarif">Ligne tarifaire</option>
                            <option value="texte">Texte type</option>
                        </select>
                    </x-ui.field>
                    <x-ui.field label="Libellé">
                        <x-ui.input wire:model="label" required />
                    </x-ui.field>
                    @error('label') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                    <x-ui.field label="Détail">
                        <x-ui.textarea rows="2" wire:model="detail" />
                    </x-ui.field>
                    <x-ui.field label="Montant, pour une ligne tarifaire">
                        <x-ui.input type="number" min="0" wire:model="amount" />
                    </x-ui.field>
                    <x-ui.field label="Date d’échéance">
                        <x-ui.input type="date" wire:model="expiresOn" />
                    </x-ui.field>
                    <x-ui.field label="Fichier">
                        <input class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium dark:text-gray-300 dark:file:bg-white/10 dark:file:text-white" type="file" wire:model="file">
                    </x-ui.field>
                    @error('file') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                </form>
            </x-ui.drawer>
        @endif

        <x-ui.panel class="mt-4" title="{{ __('screens.tax') }}" x-show="section === 'tax'" x-cloak>
            <p class="text-sm text-gray-600 dark:text-gray-400">Cette ligne est écrite sur les réponses de l’entreprise. Filinfo garde « TVA non applicable » quand la ligne est vide.</p>
            <form id="tax-form" class="mt-4 grid max-w-3xl gap-3" wire:submit="saveTax">
                <x-ui.field label="Régime fiscal">
                    <x-ui.input wire:model="taxRegime" maxlength="180" />
                </x-ui.field>
                @error('taxRegime') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            </form>
        </x-ui.panel>
    @endcan
</div>

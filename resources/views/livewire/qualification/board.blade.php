<div x-data="{ q: '', section: 'scores', decision: '' }">
    <x-ui.page-header heading="{{ __('nav.qualification') }}" :badge="__('ui.files_count', ['count' => $recordCount])">
        <x-slot:actions>
            @can('qualification.ecrire')
                <x-ui.icon-button tooltip="{{ __('screens.score_notices') }}" wire:click="propose" wire:loading.attr="disabled" wire:target="propose">
                    <x-ui.icon name="spark" />
                </x-ui.icon-button>
                <x-ui.icon-button tooltip="{{ __('screens.company_profile') }}" wire:click="openProfile">
                    <x-ui.icon name="pencil" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        Chaque avis est noté à partir des lignes écrites dans le profil de {{ $company->name }} : domaines, mots-clés, régions, montants et agréments.
        Un responsable retient la proposition ou l’écarte.
        La note d’opportunité reprend la concurrence observée pour le même acheteur ou le même domaine.
        Elle reste vide tant qu’aucune participation, aucun résultat infructueux et aucune relance ne sont enregistrés.
        Le détail est dans <a href="{{ url('/opportunites') }}" class="font-medium underline">Opportunités</a>.
    </p>

    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif

    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Proposé" :value="$proposedCount" />
        <x-ui.stat label="Retenu" :value="$retainedCount" />
        <x-ui.stat label="Écarté" :value="$setAsideCount" />
        <x-ui.stat :label="__('screens.opportunity')" :value="$opportunityCount > 0 ? $opportunityCount : __('screens.unavailable')" />
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg bg-white p-1 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" role="tablist">
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'scores'" :class="section === 'scores' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'scores'">Notes</button>
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" wire:click="openProfile">Profil</button>
        </div>
        <div class="list-filter-row" x-show="section === 'scores'" x-cloak>
            <label class="list-filter-row__select">
                <span class="sr-only">Décision</span>
                <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="decision = $event.target.value">
                    <option value="">Toutes les décisions</option>
                    <option value="proposee">Proposé</option>
                    <option value="retenu">Retenu</option>
                    <option value="ecarte">Écarté</option>
                </select>
            </label>
            <label class="list-filter-row__search">
                <span class="sr-only">{{ __('ui.search') }}</span>
                <x-ui.input type="search" x-model="q" placeholder="{{ __('ui.search') }}" />
            </label>
        </div>
    </div>

    <x-ui.panel class="mt-4" flush x-show="section === 'scores'" x-cloak>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-3">{{ __('ui.notices') }}</th>
                        <th class="px-3 py-3">Note</th>
                        <th class="px-3 py-3">Opportunité</th>
                        <th class="px-3 py-3">Décision</th>
                        <th class="px-3 py-3 text-right">{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($qualifications as $qualification)
                        <tr class="align-top" wire:key="qualification-{{ $qualification->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!decision || decision === '{{ $qualification->status }}')">
                            <td class="px-3 py-3">
                                <div class="font-medium text-gray-950 dark:text-white">
                                    <button type="button" class="text-left font-medium hover:underline" wire:click="showNotice({{ $qualification->notice_id }})">{{ $qualification->notice->object }}</button>
                                </div>
                                <div class="mt-1 text-gray-500">{{ $qualification->justification }}</div>
                            </td>
                            <td class="px-3 py-3">{{ $qualification->score === null ? 'Profil vide' : $qualification->score }}</td>
                            <td class="px-3 py-3 text-gray-500">{{ $qualification->opportunity === null ? __('screens.unavailable') : $qualification->opportunity }}</td>
                            <td class="px-3 py-3">
                                @if ($qualification->status === 'retenu')
                                    <x-ui.badge tone="success">Retenu</x-ui.badge>
                                @elseif ($qualification->status === 'ecarte')
                                    <x-ui.badge>Écarté</x-ui.badge>
                                @else
                                    <x-ui.badge tone="warning">Proposé</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if ($qualification->status === 'proposee')
                                    @can('qualification.valider')
                                        <div class="flex justify-end gap-1">
                                            <x-ui.icon-button tooltip="{{ __('screens.keep') }}" wire:click="decide({{ $qualification->id }}, 'retenu')" wire:loading.attr="disabled">
                                                <x-ui.icon name="thumb-up" />
                                            </x-ui.icon-button>
                                            <x-ui.icon-button tooltip="{{ __('screens.drop') }}" wire:click="decide({{ $qualification->id }}, 'ecarte')" wire:loading.attr="disabled">
                                                <x-ui.icon name="thumb-down" />
                                            </x-ui.icon-button>
                                        </div>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-3 py-8 text-sm text-gray-500" colspan="5">Aucune note. Noter les avis après la collecte.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$qualifications" />
    </x-ui.panel>

    @can('qualification.ecrire')
        @if ($drawer)
            @php $showCompany = in_array('company', $linked, true); @endphp
            <x-ui.drawer
                wire:key="profile-drawer"
                :title="__('screens.company_profile')"
                :subtitle="$company->name"
                close="$wire.closeDrawer()"
                save="saveProfile"
                save-key="qualification"
                :panels="1 + ($showCompany ? 1 : 0)"
            >
                <x-slot:linked>
                    @if ($showCompany)
                        <livewire:drawers.company-panel :company-id="$company->id" wire:key="profile-company-{{ $company->id }}" />
                    @endif
                </x-slot:linked>
                <x-slot:rail>
                    <x-ui.drawer-rail-button icon="building-office" :label="__('drawer.company')" :active="$showCompany" wire:click="toggleLinked('company')" />
                </x-slot:rail>
                <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">Une ligne par domaine, mot-clé, région ou agrément. Un montant vide reste vide.</p>
                <form id="profile-form" class="grid gap-4" wire:submit="saveProfile">
                    <x-ui.field label="Domaines, un par ligne">
                        <x-ui.textarea rows="4" wire:model="domains" />
                    </x-ui.field>
                    <x-ui.field label="Mots-clés, un par ligne">
                        <x-ui.textarea rows="5" wire:model="keywords" />
                    </x-ui.field>
                    <x-ui.field label="Régions, une par ligne">
                        <x-ui.textarea rows="3" wire:model="regions" />
                    </x-ui.field>
                    <x-ui.field label="Agréments détenus, un par ligne">
                        <x-ui.textarea rows="3" wire:model="approvals" />
                    </x-ui.field>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-ui.field label="Montant minimum">
                            <x-ui.input type="number" min="0" wire:model="amountMin" />
                        </x-ui.field>
                        <x-ui.field label="Montant maximum">
                            <x-ui.input type="number" min="0" wire:model="amountMax" />
                        </x-ui.field>
                    </div>
                    @error('amount_min') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                    @error('amount_max') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                </form>
            </x-ui.drawer>
        @endif
    @endcan
</div>

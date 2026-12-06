@php
    use App\Support\DecisionLabels;

    $selected = $notices->firstWhere('id', (int) $noticeId);
    $deadline = $selected?->deadline_on?->locale(app()->getLocale())->isoFormat('D MMMM YYYY');
    $deadlineTime = is_array($selected?->details ?? null) ? ($selected->details['deadline_time'] ?? null) : null;
    $lots = is_array($selected?->details ?? null) && is_array($selected->details['lots'] ?? null) ? $selected->details['lots'] : [];
@endphp

<div x-data="{ q: '', section: 'records', choice: '' }">
    <x-ui.page-header heading="{{ __('nav.decision') }}" :badge="__('ui.files_count', ['count' => $recordCount])">
        <x-slot:actions>
            @can('decision.valider')
                <x-ui.icon-button tooltip="{{ __('screens.record_decision') }}" wire:click="create">
                    <x-ui.icon name="plus" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        Une fiche par avis pour {{ $company->name }} : intérêt, capacité, pièces disponibles, partenaires, risques, et le délai écrit sur l’avis.
        Une personne enregistre la décision avec l’heure et le motif.
        Un groupement ou une sous-traitance peut nommer le Cabinet quand la fiche de projet le prévoit.
        {{ __('screens.decision_intro') }}
    </p>

    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif

    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Répondre" :value="$respondCount" />
        <x-ui.stat label="Attendre" :value="$waitCount" />
        <x-ui.stat label="Renoncer" :value="$declineCount" />
        <x-ui.stat label="Bloqué" :value="$blockedCount" />
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg bg-white p-1 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" role="tablist">
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'records'" :class="section === 'records' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'records'">Fiches</button>
        </div>
        <div class="list-filter-row" x-show="section === 'records'" x-cloak>
            <label class="list-filter-row__select">
                <span class="sr-only">Choix</span>
                <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="choice = $event.target.value">
                    <option value="">Tous les choix</option>
                    <option value="repondre">Répondre</option>
                    <option value="attendre">Attendre</option>
                    <option value="renoncer">Renoncer</option>
                    <option value="groupement">Groupement</option>
                    <option value="sous_traitance">Sous-traitance</option>
                    <option value="bloque">Bloqué</option>
                </select>
            </label>
            <label class="list-filter-row__search">
                <span class="sr-only">{{ __('ui.search') }}</span>
                <x-ui.input type="search" x-model="q" placeholder="{{ __('ui.search') }}" />
            </label>
        </div>
    </div>

    <x-ui.panel class="mt-4" flush x-show="section === 'records'" x-cloak>
        <x-ui.list :layout="$this->lists['decisions']">
            @forelse ($decisions as $decision)
                @php [$choiceLabel, $choiceTone] = DecisionLabels::choice($decision->choice); @endphp
                <x-ui.list-row wire:key="decision-{{ $decision->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!choice || choice === '{{ $decision->choice }}')">
                    <x-slot:primary>
                        <x-ui.list-cell col="notice">
                            <div class="font-medium text-gray-950 dark:text-white">
                                @can('decision.valider')
                                    <button type="button" class="text-left font-medium hover:underline" wire:click="edit({{ $decision->id }})">{{ $decision->notice->object }}</button>
                                @else
                                    {{ $decision->notice->object }}
                                @endcan
                            </div>
                            <div class="mt-1 text-gray-500">{{ $decision->motive }}</div>
                            @if ($reason = DecisionLabels::block($decision->blocked_reason))
                                <div class="mt-1 text-red-700 dark:text-red-400">{{ $reason }}</div>
                            @endif
                        </x-ui.list-cell>
                    </x-slot:primary>
                    <x-ui.list-cell col="choice"><x-ui.badge :tone="$choiceTone">{{ $choiceLabel }}</x-ui.badge></x-ui.list-cell>
                    <x-ui.list-cell col="author">{{ $decision->author_name ?: __('ui.not_written') }}</x-ui.list-cell>
                    <x-ui.list-cell col="decided">{{ $decision->decided_at?->timezone(config('vigimarches.timezone'))->locale(app()->getLocale())->isoFormat('D MMMM YYYY HH:mm') ?? __('ui.not_written') }}</x-ui.list-cell>
                    <x-ui.list-cell col="deadline">
                        {{ $decision->notice->deadline_on?->locale(app()->getLocale())->isoFormat('D MMMM YYYY') ?? __('ui.not_written') }}
                        @if (is_array($decision->notice->details) && filled($decision->notice->details['deadline_time'] ?? null))
                            <div class="text-gray-500">{{ $decision->notice->details['deadline_time'] }}</div>
                        @endif
                    </x-ui.list-cell>
                    <x-slot:actions>
                        @can('decision.valider')
                            <x-ui.icon-button tooltip="{{ __('screens.edit') }}" wire:click="edit({{ $decision->id }})">
                                <x-ui.icon name="pencil" />
                            </x-ui.icon-button>
                        @endcan
                        @can('decision.supprimer')
                            <x-ui.icon-button tone="danger" tooltip="{{ __('confirm.delete') }}" wire:click="delete({{ $decision->id }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $decision->notice->object]) }}" data-vm-confirm-title="{{ __('confirm.title') }}">
                                <x-ui.icon name="trash" />
                            </x-ui.icon-button>
                        @endcan
                    </x-slot:actions>
                </x-ui.list-row>
            @empty
                <x-ui.empty>Aucune décision. Une décision se prend sur un avis qui n’a pas été écarté.</x-ui.empty>
            @endforelse
        </x-ui.list>
        <x-ui.pagination :paginator="$decisions" />
    </x-ui.panel>

    @can('decision.valider')
        @if ($drawer)
            @php
                $canSeeNotice = $noticeId && auth()->user()->can('avis.lire');
                $showNotice = $editingId && $canSeeNotice && in_array('notice', $linked, true);
            @endphp
            <x-ui.drawer
                wire:key="decision-drawer-{{ $editingId ?? 'new' }}"
                :title="$editingId ? __('screens.decision_sheet') : __('screens.record_decision')"
                close="$wire.closeDrawer()"
                save="save"
                save-key="decision"
                :panels="1 + ($showNotice ? 1 : 0)"
            >
                <x-slot:linked>
                    @if ($showNotice)
                        <livewire:drawers.notice-panel :notice-id="(int) $noticeId" wire:key="decision-notice-{{ $noticeId }}" />
                    @endif
                </x-slot:linked>
                <x-slot:rail>
                    @if ($canSeeNotice)
                        <x-ui.drawer-rail-button icon="document" :label="__('drawer.notice')" :active="$showNotice" wire:click="toggleLinked('notice')" />
                    @endif
                    @if ($editingId)
                        @can('decision.supprimer')
                            <x-ui.drawer-rail-divider />
                            <x-ui.drawer-rail-button icon="trash" tone="danger" :label="__('confirm.delete')" wire:click="delete({{ $editingId }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $motive !== '' ? $motive : __('nav.decision')]) }}" data-vm-confirm-title="{{ __('confirm.title') }}" />
                        @endcan
                    @endif
                </x-slot:rail>
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
                Délai : {{ $deadline ?: __('ui.not_written') }}@if (filled($deadlineTime)) · {{ $deadlineTime }}@endif.
                Enregistrer le même avis remplace cette fiche.
            </p>
            @if ($lots !== [])
                <ul class="mt-2 list-disc pl-5 text-sm text-gray-600 dark:text-gray-400">
                    @foreach ($lots as $lot)
                        <li>{{ $lot }}</li>
                    @endforeach
                </ul>
            @endif
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
                Pièces déjà dans le coffre :
                {{ $pieces->isEmpty() ? 'aucune.' : $pieces->pluck('label')->join(', ').'.' }}
            </p>
            <form id="decision-form" class="mt-4 grid max-w-3xl gap-3" wire:submit="save">
                <x-ui.field label="Avis">
                    <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model.live="noticeId" required>
                        <option value="">Choisir</option>
                        @foreach ($notices as $notice)
                            <option value="{{ $notice->id }}" @selected($notice->id === (int) $noticeId)>{{ $notice->object }}</option>
                        @endforeach
                    </select>
                </x-ui.field>
                @error('notice_id') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                <x-ui.field label="Intérêt">
                    <textarea class="block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="2" wire:model="interest"></textarea>
                </x-ui.field>
                <x-ui.field label="Capacité">
                    <textarea class="block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="2" wire:model="capacity"></textarea>
                </x-ui.field>
                <x-ui.field label="Pièces disponibles">
                    <textarea class="block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="2" wire:model="piecesNote"></textarea>
                </x-ui.field>
                <x-ui.field label="Partenaires, y compris un groupement ou une sous-traitance">
                    <textarea class="block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="2" wire:model="partners"></textarea>
                </x-ui.field>
                <x-ui.field label="Risques">
                    <textarea class="block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="2" wire:model="risks"></textarea>
                </x-ui.field>
                <x-ui.field label="Choix">
                    <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="choice" required>
                        <option value="repondre">Répondre</option>
                        <option value="attendre">Attendre</option>
                        <option value="renoncer">Renoncer</option>
                        <option value="groupement">Groupement</option>
                        <option value="sous_traitance">Sous-traitance</option>
                    </select>
                </x-ui.field>
                <x-ui.field label="Motif">
                    <textarea class="block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="2" wire:model="motive" required></textarea>
                </x-ui.field>
                @error('motive') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                <x-ui.field label="Personne qui décide">
                    <x-ui.input wire:model="authorName" required />
                </x-ui.field>
                @error('author_name') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" class="rounded border-gray-300 text-gray-900 focus:ring-gray-900 dark:border-white/20 dark:bg-gray-950" wire:model="direction">
                    La direction autorise deux réponses séparées
                </label>
            </form>
            </x-ui.drawer>
        @endif
    @endcan
</div>

@php
    use App\Support\CollectionLabels;
@endphp

<div x-data="{ q: @js(request('q', '')), section: 'notices', openId: null, kind: '' }">
    <x-ui.page-header heading="{{ __('nav.avis') }}" :badge="__('ui.files_count', ['count' => $noticeCount])">
        <x-slot:actions>
            @can('avis.ecrire')
                <x-ui.icon-button tooltip="{{ __('screens.collect') }}" wire:click="collect" wire:loading.attr="disabled" wire:target="collect">
                    <x-ui.icon name="refresh" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        Les sources publiques sont lues à 03:00, 08:00, 12:00 et 16:00, heure de Ouagadougou.
        L’édition du ministère fait foi. La même annonce vue ailleurs reste une seule fiche, et un écart est signalé.
        Un champ qui n’est pas écrit sur la source reste vide.
    </p>

    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif

    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Avis" :value="$noticeCount" />
        <x-ui.stat label="Éditions" :value="$editionCount" />
        <x-ui.stat label="Sources" :value="$sourceCount" />
        <x-ui.stat label="Champs non lus" :value="$unreadCount" />
    </div>

    @if ($gaps !== [])
        <x-ui.panel class="mt-4" title="{{ __('screens.missing_numbers') }}">
            <p class="text-sm text-gray-600 dark:text-gray-400">Trous dans la suite officielle déjà collectée.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach (array_slice($gaps, 0, 20) as $number)
                    <x-ui.badge tone="warning">{{ $number }}</x-ui.badge>
                @endforeach
                @if (count($gaps) > 20)
                    <x-ui.badge>+{{ count($gaps) - 20 }}</x-ui.badge>
                @endif
            </div>
        </x-ui.panel>
    @endif

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg bg-white p-1 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" role="tablist">
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'notices'" :class="section === 'notices' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'notices'">Avis</button>
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'editions'" :class="section === 'editions' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'editions'">Éditions</button>
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'sources'" :class="section === 'sources' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'sources'">Sources</button>
        </div>
        <div class="list-filter-row">
            <label class="list-filter-row__select" x-show="section === 'notices'" x-cloak>
                <span class="sr-only">{{ __('ui.filter_type') }}</span>
                <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="kind = $event.target.value">
                    <option value="">{{ __('ui.all_types') }}</option>
                    <option value="avis">Avis</option>
                    <option value="rectificatif">Rectificatif</option>
                    <option value="annulation">Annulation</option>
                    <option value="report">Report</option>
                    <option value="texte">Texte</option>
                    <option value="resultat">Résultat</option>
                    <option value="plan">Plan</option>
                </select>
            </label>
            <label class="list-filter-row__search">
                <span class="sr-only">{{ __('ui.search') }}</span>
                <x-ui.input type="search" x-model="q" placeholder="{{ __('ui.search') }}" />
            </label>
        </div>
    </div>

    <x-ui.panel class="mt-4" flush x-show="section === 'notices'" x-cloak>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[56rem] text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-3">{{ __('ui.type') }}</th>
                        <th class="px-3 py-3">{{ __('ui.object') }}</th>
                        <th class="px-3 py-3">{{ __('ui.authority') }}</th>
                        <th class="px-3 py-3">{{ __('ui.reference') }}</th>
                        <th class="px-3 py-3">{{ __('ui.deadline') }}</th>
                        <th class="px-3 py-3">{{ __('ui.sources') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($notices as $notice)
                        @php [$kindLabel, $kindTone] = CollectionLabels::kind($notice->kind); @endphp
                        <tr class="align-top" wire:key="notice-{{ $notice->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!kind || kind === '{{ $notice->kind ?: 'avis' }}')">
                            <td class="px-3 py-3"><x-ui.badge :tone="$kindTone">{{ $kindLabel }}</x-ui.badge></td>
                            <td class="px-3 py-3">
                                <button type="button" class="text-left font-medium text-gray-950 hover:underline dark:text-white" x-on:click="openId = {{ $notice->id }}">{{ $notice->object }}</button>
                                @if ($notice->published_on)
                                    <div class="text-gray-500">{{ $notice->published_on->format('d M Y') }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-gray-700 dark:text-gray-200">{{ $notice->authority ?: __('ui.not_written') }}</td>
                            <td class="px-3 py-3 text-gray-700 dark:text-gray-200">
                                {{ $notice->reference ?: __('ui.not_written') }}
                                @if ($notice->quotidien_number)
                                    <div class="text-gray-500">N° {{ $notice->quotidien_number }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-gray-700 dark:text-gray-200">{{ $notice->deadline_on?->format('d M Y') ?? __('ui.not_written') }}</td>
                            <td class="px-3 py-3 text-gray-700 dark:text-gray-200">
                                {{ $notice->sightings->map(fn ($sighting) => $sighting->source->name)->unique()->implode(', ') ?: __('ui.not_written') }}
                                @foreach ($notice->sightings as $sighting)
                                    @php $difference = CollectionLabels::discrepancy($sighting->discrepancy); @endphp
                                    @if ($difference)
                                        <div class="mt-1"><x-ui.badge tone="danger">{{ $difference }}</x-ui.badge></div>
                                    @endif
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6"><x-ui.empty>Aucun avis pour le moment.</x-ui.empty></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$notices" />
    </x-ui.panel>

    <x-ui.panel class="mt-4" flush x-show="section === 'editions'" x-cloak>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-3">Édition</th>
                        <th class="px-3 py-3">{{ __('ui.source') }}</th>
                        <th class="px-3 py-3">Parution</th>
                        <th class="px-3 py-3">Récupération</th>
                        <th class="px-3 py-3">Lecture</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($editions as $edition)
                        @php [$readLabel, $readTone] = CollectionLabels::textStatus($edition->text_status); @endphp
                        <tr wire:key="edition-{{ $edition->id }}" x-show="!q || $el.innerText.toLowerCase().includes(q.toLowerCase())">
                            <td class="px-3 py-3">
                                <a class="font-medium text-gray-950 hover:underline dark:text-white" href="{{ $edition->document_url }}">{{ $edition->title }}</a>
                                @if ($edition->number)
                                    <div class="text-gray-500">N° {{ $edition->number }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-gray-700 dark:text-gray-200">{{ $edition->source->name }}</td>
                            <td class="px-3 py-3 text-gray-700 dark:text-gray-200">{{ $edition->published_on?->format('d M Y') ?? __('ui.not_written') }}</td>
                            <td class="px-3 py-3 text-gray-700 dark:text-gray-200">{{ $edition->retrieved_at?->timezone(config('vigimarches.timezone'))->format('d M Y H:i') ?? __('ui.not_written') }}</td>
                            <td class="px-3 py-3">
                                <x-ui.badge :tone="$readTone">{{ $readLabel }}</x-ui.badge>
                                @php $note = CollectionLabels::textNote($edition->text_note); @endphp
                                @if ($note)
                                    <div class="mt-1 max-w-xs text-gray-500">{{ $note }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"><x-ui.empty>Aucune édition collectée.</x-ui.empty></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$editions" />
    </x-ui.panel>

    <div class="mt-4 grid gap-4 xl:grid-cols-[minmax(0,1fr)_22rem]" x-show="section === 'sources'" x-cloak>
        <x-ui.panel flush>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[40rem] text-left text-sm">
                    <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-3 py-3">{{ __('ui.source') }}</th>
                            <th class="px-3 py-3">Catégorie</th>
                            <th class="px-3 py-3">Dernière collecte</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                        @foreach ($sources as $source)
                            @php $error = CollectionLabels::sourceError($source->last_error); @endphp
                            <tr wire:key="source-{{ $source->id }}" x-show="!q || $el.innerText.toLowerCase().includes(q.toLowerCase())">
                                <td class="px-3 py-3">
                                    <a class="font-medium text-gray-950 hover:underline dark:text-white" href="{{ $source->url }}">{{ $source->name }}</a>
                                    <div class="mt-1">
                                        <x-ui.badge :tone="$source->official ? 'success' : 'gray'">{{ $source->official ? 'Fait foi' : 'Complémentaire' }}</x-ui.badge>
                                    </div>
                                    @if ($error)
                                        <div class="mt-1 text-red-700 dark:text-red-400">{{ $error }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-gray-700 dark:text-gray-200">{{ CollectionLabels::category($source->category) }}</td>
                                <td class="px-3 py-3 text-gray-700 dark:text-gray-200">{{ $source->last_collected_at?->timezone(config('vigimarches.timezone'))->format('d M Y H:i') ?? 'Pas encore' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-ui.pagination :paginator="$sources" />
        </x-ui.panel>

        @can('avis.ecrire')
            <x-ui.panel title="{{ __('screens.add_page') }}">
                <x-slot:actions>
                    <x-ui.icon-button type="submit" form="add-source-form" tooltip="{{ __('screens.add_source') }}" wire:loading.attr="disabled" wire:target="store">
                        <x-ui.icon name="check" />
                    </x-ui.icon-button>
                </x-slot:actions>
                <p class="text-sm text-gray-600 dark:text-gray-400">Une page publique qui mène à des avis : presse, État, entreprise, organisation ou bailleur.</p>
                <form id="add-source-form" class="mt-4 grid gap-3" wire:submit="store">
                    <x-ui.field label="Nom">
                        <x-ui.input type="text" wire:model="name" required />
                    </x-ui.field>
                    @error('name') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                    <x-ui.field label="URL">
                        <x-ui.input type="url" wire:model="url" placeholder="https://" required />
                    </x-ui.field>
                    @error('url') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                    <x-ui.field label="Catégorie">
                        <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="category" required>
                            @foreach ($categories as $category)
                                <option value="{{ $category->value }}">{{ CollectionLabels::category($category) }}</option>
                            @endforeach
                        </select>
                    </x-ui.field>
                    <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                        <input type="checkbox" wire:model="official" class="rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                        Cette source fait foi
                    </label>
                </form>
            </x-ui.panel>
        @endcan
    </div>

    <div class="fixed inset-0 z-50" x-show="openId !== null" x-cloak>
        <div class="absolute inset-0 bg-gray-950/50" x-on:click="openId = null"></div>
        <aside class="absolute inset-y-0 right-0 flex w-full max-w-xl flex-col bg-white shadow-xl ring-1 ring-gray-950/10 dark:bg-gray-900 dark:ring-white/10" role="dialog" aria-label="Avis">
            <header class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-white/10">
                <h2 class="text-lg font-bold tracking-tight text-gray-950 dark:text-white">Avis</h2>
                <x-ui.icon-button tooltip="{{ __('ui.close') }}" x-on:click="openId = null">
                    <x-ui.icon name="x" />
                </x-ui.icon-button>
            </header>
            <div class="min-h-0 flex-1 overflow-y-auto px-5 py-2">
                @foreach ($notices as $notice)
                    @php
                        [$kindLabel, $kindTone] = CollectionLabels::kind($notice->kind);
                        $details = $notice->details ?? [];
                    @endphp
                    <div x-show="openId === {{ $notice->id }}" x-cloak wire:key="drawer-{{ $notice->id }}">
                        <div class="flex items-start justify-between gap-3 py-3">
                            <p class="text-base font-semibold text-gray-950 dark:text-white">{{ $notice->object }}</p>
                            <x-ui.badge :tone="$kindTone">{{ $kindLabel }}</x-ui.badge>
                        </div>
                        <dl>
                            <x-notice.value label="Autorité" :value="$notice->authority" />
                            <x-notice.value label="Référence" :value="$notice->reference" />
                            <x-notice.value label="Procédure" :value="$notice->procedure_type" />
                            <x-notice.value label="Parution" :value="$notice->published_on?->format('d M Y')" />
                            <x-notice.value label="Date limite" :value="$notice->deadline_on?->format('d M Y')" />
                            <x-notice.value label="Heure limite" :value="$details['deadline_time'] ?? null" />
                            <x-notice.value label="Montant prévisionnel" :value="$details['estimated_amount'] ?? null" />
                            <x-notice.value label="Prix du dossier" :value="$details['dossier_price'] ?? null" />
                            <x-notice.value label="Caution" :value="$details['guarantee'] ?? null" />
                            <x-notice.value label="Lieu de retrait" :value="$details['withdrawal_place'] ?? null" />
                            <x-notice.value label="Lieu de dépôt" :value="$details['submission_place'] ?? null" />
                            <x-notice.value label="Conditions" :value="$details['conditions'] ?? null" />
                            <x-notice.value label="Lots" :value="$details['lots'] ?? null" />
                            <x-notice.value label="Page source" :value="$details['source_page'] ?? null" />
                            <x-notice.value label="Numéro" :value="$notice->quotidien_number" />
                        </dl>
                        <h3 class="mt-6 text-sm font-semibold text-gray-950 dark:text-white">Pièces</h3>
                        @if ($notice->requirements === null)
                            <p class="mt-2 text-sm text-gray-400">Non lu</p>
                        @elseif ($notice->requirements === [])
                            <p class="mt-2 text-sm text-gray-400">{{ __('ui.not_written') }}</p>
                        @else
                            @foreach (['remettre', 'retirer'] as $requirementKind)
                                @php $items = collect($notice->requirements)->where('kind', $requirementKind); @endphp
                                @if ($items->isNotEmpty())
                                    <p class="mt-3 text-sm font-medium text-gray-700 dark:text-gray-300">{{ CollectionLabels::requirement($requirementKind) }}</p>
                                    <ul class="mt-1 list-disc pl-5 text-sm text-gray-700 dark:text-gray-200">
                                        @foreach ($items as $item)
                                            <li>{{ $item['label'] }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            @endforeach
                        @endif
                        <h3 class="mt-6 text-sm font-semibold text-gray-950 dark:text-white">Sources</h3>
                        <ul class="mt-2 space-y-2 text-sm">
                            @foreach ($notice->sightings as $sighting)
                                <li>
                                    <a class="font-medium text-gray-950 hover:underline dark:text-white" href="{{ $sighting->url }}">{{ $sighting->source->name }}</a>
                                    <div class="text-gray-500">{{ $sighting->retrieved_at?->timezone(config('vigimarches.timezone'))->format('d M Y H:i') }}</div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </aside>
    </div>
</div>

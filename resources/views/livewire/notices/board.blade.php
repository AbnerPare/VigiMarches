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
                <x-ui.icon-button tooltip="{{ __('screens.add_page') }}" wire:click="create">
                    <x-ui.icon name="plus" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        {{ __('Les sources publiques sont lues à 03:00, 08:00, 12:00 et 16:00, heure de Ouagadougou.') }}
        {{ __('L’édition du ministère fait foi. La même annonce vue ailleurs reste une seule fiche, et un écart est signalé.') }}
        {{ __('Un champ qui n’est pas écrit sur la source reste vide.') }}
    </p>

    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif

    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat :label="__('ui.notices')" :value="$noticeCount" />
        <x-ui.stat :label="__('Éditions')" :value="$editionCount" />
        <x-ui.stat :label="__('Sources')" :value="$sourceCount" />
        <x-ui.stat :label="__('Champs non lus')" :value="$unreadCount" />
    </div>

    @if ($gaps !== [])
        <x-ui.panel class="mt-4" title="{{ __('screens.missing_numbers') }}">
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('Trous dans la suite officielle déjà collectée.') }}</p>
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
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'notices'" :class="section === 'notices' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'notices'">{{ __('ui.notices') }}</button>
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'editions'" :class="section === 'editions' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'editions'">{{ __('Éditions') }}</button>
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'sources'" :class="section === 'sources' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'sources'">{{ __('Sources') }}</button>
        </div>
        <div class="list-filter-row">
            <label class="list-filter-row__select" x-show="section === 'notices'" x-cloak>
                <span class="sr-only">{{ __('ui.filter_type') }}</span>
                <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="kind = $event.target.value">
                    <option value="">{{ __('ui.all_types') }}</option>
                    <option value="avis">{{ __('Avis') }}</option>
                    <option value="rectificatif">{{ __('Rectificatif') }}</option>
                    <option value="annulation">{{ __('Annulation') }}</option>
                    <option value="report">{{ __('Report') }}</option>
                    <option value="texte">{{ __('Texte') }}</option>
                    <option value="resultat">{{ __('Résultat') }}</option>
                    <option value="plan">{{ __('Plan') }}</option>
                    <option value="relais">{{ __('Signalés par un relais') }}</option>
                </select>
            </label>
            <label class="list-filter-row__search">
                <span class="sr-only">{{ __('ui.search') }}</span>
                <x-ui.input type="search" x-model="q" placeholder="{{ __('ui.search') }}" />
            </label>
        </div>
    </div>

    <x-ui.panel class="mt-4" flush x-show="section === 'notices'" x-cloak>
        <x-ui.list :layout="$this->lists['notices']">
            @forelse ($notices as $notice)
                @php
                    [$kindLabel, $kindTone] = CollectionLabels::kind($notice->kind);
                    $fromRelais = $notice->sightings->contains(fn ($sighting) => $sighting->source->code === \App\Services\Relais\RelaisPublisher::SOURCE_CODE);
                @endphp
                <x-ui.list-row wire:key="notice-{{ $notice->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!kind || kind === '{{ $notice->kind ?: 'avis' }}' || (kind === 'relais' && {{ $fromRelais ? 'true' : 'false' }}))">
                    <x-slot:primary>
                        <x-ui.list-cell col="kind">
                            <x-ui.badge :tone="$kindTone">{{ $kindLabel }}</x-ui.badge>
                            @if ($fromRelais)
                                <div class="mt-1"><x-ui.badge tone="info" title="{{ __('Signalé par un relais terrain') }}">{{ __('Relais') }}</x-ui.badge></div>
                            @endif
                        </x-ui.list-cell>
                        <x-ui.list-cell col="object">
                            <button type="button" class="text-left font-medium text-gray-950 hover:underline dark:text-white" wire:click="showNotice({{ $notice->id }})">{{ $notice->object }}</button>
                            @if ($notice->published_on)
                                <div class="text-gray-500">{{ $notice->published_on->format('d M Y') }}</div>
                            @endif
                        </x-ui.list-cell>
                    </x-slot:primary>
                    <x-ui.list-cell col="authority" class="text-gray-700 dark:text-gray-200">{{ $notice->authority ?: __('ui.not_written') }}</x-ui.list-cell>
                    <x-ui.list-cell col="reference" class="text-gray-700 dark:text-gray-200">
                        {{ $notice->reference ?: __('ui.not_written') }}
                        @if ($notice->quotidien_number)
                            <div class="text-gray-500">{{ __('N° :number', ['number' => $notice->quotidien_number]) }}</div>
                        @endif
                    </x-ui.list-cell>
                    <x-ui.list-cell col="deadline" class="text-gray-700 dark:text-gray-200">{{ $notice->deadline_on?->format('d M Y') ?? __('ui.not_written') }}</x-ui.list-cell>
                    <x-ui.list-cell col="sources" class="text-gray-700 dark:text-gray-200">
                        {{ $notice->sightings->map(fn ($sighting) => $sighting->source->name)->unique()->implode(', ') ?: __('ui.not_written') }}
                        @foreach ($notice->sightings as $sighting)
                            @php $difference = CollectionLabels::discrepancy($sighting->discrepancy); @endphp
                            @if ($difference)
                                <div class="mt-1"><x-ui.badge tone="danger">{{ $difference }}</x-ui.badge></div>
                            @endif
                        @endforeach
                    </x-ui.list-cell>
                    <x-slot:actions>
                        @can('decision.valider')
                            <x-ui.icon-button
                                :tooltip="$decidedNotices->has($notice->id) ? __('drawer.decision_view') : __('drawer.decision_make')"
                                :tone="$decidedNotices->has($notice->id) ? 'success' : 'default'"
                                wire:click="$dispatch('open-notice-decision', { id: {{ $notice->id }} })"
                            >
                                <x-ui.icon name="scale" />
                            </x-ui.icon-button>
                        @endcan
                        @if (in_array($notice->id, $deletableNotices, true))
                            <x-ui.icon-button
                                tone="danger"
                                :tooltip="__('Supprimer l’avis')"
                                wire:click="deleteNotice({{ $notice->id }})"
                                data-vm-confirm="{{ __('L’avis « :name » sera supprimé définitivement. Sa photo de relais revient dans les relais à traiter.', ['name' => \Illuminate\Support\Str::limit($notice->object, 80)]) }}"
                                data-vm-confirm-title="{{ __('Supprimer l’avis ?') }}"
                            >
                                <x-ui.icon name="trash" />
                            </x-ui.icon-button>
                        @endif
                    </x-slot:actions>
                </x-ui.list-row>
            @empty
                <x-ui.empty>{{ __('Aucun avis pour le moment.') }}</x-ui.empty>
            @endforelse
        </x-ui.list>
        <x-ui.pagination :paginator="$notices" />
    </x-ui.panel>

    <x-ui.panel class="mt-4" flush x-show="section === 'editions'" x-cloak>
        <x-ui.list :layout="$this->lists['editions']">
            @forelse ($editions as $edition)
                @php [$readLabel, $readTone] = CollectionLabels::textStatus($edition->text_status); @endphp
                <x-ui.list-row wire:key="edition-{{ $edition->id }}" x-show="!q || $el.innerText.toLowerCase().includes(q.toLowerCase())">
                    <x-slot:primary>
                        <x-ui.list-cell col="title">
                            <a class="font-medium text-gray-950 hover:underline dark:text-white" href="{{ $edition->document_url }}">{{ $edition->title }}</a>
                            @if ($edition->number)
                                <div class="text-gray-500">{{ __('N° :number', ['number' => $edition->number]) }}</div>
                            @endif
                        </x-ui.list-cell>
                    </x-slot:primary>
                    <x-ui.list-cell col="source" class="text-gray-700 dark:text-gray-200">{{ $edition->source->name }}</x-ui.list-cell>
                    <x-ui.list-cell col="published" class="text-gray-700 dark:text-gray-200">{{ $edition->published_on?->format('d M Y') ?? __('ui.not_written') }}</x-ui.list-cell>
                    <x-ui.list-cell col="retrieved" class="text-gray-700 dark:text-gray-200">{{ $edition->retrieved_at?->timezone(config('vigimarches.timezone'))->format('d M Y H:i') ?? __('ui.not_written') }}</x-ui.list-cell>
                    <x-ui.list-cell col="reading">
                        <x-ui.badge :tone="$readTone">{{ $readLabel }}</x-ui.badge>
                        @php $note = CollectionLabels::textNote($edition->text_note); @endphp
                        @if ($note)
                            <div class="mt-1 text-gray-500">{{ $note }}</div>
                        @endif
                    </x-ui.list-cell>
                </x-ui.list-row>
            @empty
                <x-ui.empty>{{ __('Aucune édition collectée.') }}</x-ui.empty>
            @endforelse
        </x-ui.list>
        <x-ui.pagination :paginator="$editions" />
    </x-ui.panel>

    <div class="mt-4" x-show="section === 'sources'" x-cloak>
        <x-ui.panel flush>
            <x-ui.list :layout="$this->lists['sources']">
                @foreach ($sources as $source)
                    @php $error = CollectionLabels::sourceError($source->last_error); @endphp
                    <x-ui.list-row wire:key="source-{{ $source->id }}" x-show="!q || $el.innerText.toLowerCase().includes(q.toLowerCase())">
                        <x-slot:primary>
                            <x-ui.list-cell col="name">
                                <button type="button" class="text-left font-medium text-gray-950 hover:underline dark:text-white" wire:click="edit({{ $source->id }})">{{ $source->name }}</button>
                                <div class="mt-1">
                                    <x-ui.badge :tone="$source->official ? 'success' : 'gray'">{{ $source->official ? __('Fait foi') : __('Complémentaire') }}</x-ui.badge>
                                </div>
                                @if ($error)
                                    <div class="mt-1 text-red-700 dark:text-red-400">{{ $error }}</div>
                                @endif
                            </x-ui.list-cell>
                        </x-slot:primary>
                        <x-ui.list-cell col="category" class="text-gray-700 dark:text-gray-200">{{ CollectionLabels::category($source->category) }}</x-ui.list-cell>
                        <x-ui.list-cell col="collected" class="text-gray-700 dark:text-gray-200">{{ $source->last_collected_at?->timezone(config('vigimarches.timezone'))->format('d M Y H:i') ?? __('Pas encore') }}</x-ui.list-cell>
                        <x-slot:actions>
                            @can('avis.ecrire')
                                <x-ui.icon-button tooltip="{{ __('screens.edit') }}" wire:click="edit({{ $source->id }})">
                                    <x-ui.icon name="pencil" />
                                </x-ui.icon-button>
                            @endcan
                            @if ($source->collector === 'html')
                                @can('avis.supprimer')
                                    <x-ui.icon-button tone="danger" tooltip="{{ __('confirm.delete') }}" wire:click="delete({{ $source->id }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $source->name]) }}" data-vm-confirm-title="{{ __('confirm.title') }}">
                                        <x-ui.icon name="trash" />
                                    </x-ui.icon-button>
                                @endcan
                            @endif
                        </x-slot:actions>
                    </x-ui.list-row>
                @endforeach
            </x-ui.list>
            <x-ui.pagination :paginator="$sources" />
        </x-ui.panel>
    </div>

    @if ($drawer)
        <x-ui.drawer
            wire:key="source-drawer-{{ $editingId ?? 'new' }}"
            :title="$editingId ? __('screens.edit') : __('screens.add_page')"
            :subtitle="$name"
            close="$wire.closeDrawer()"
            save="store"
            :can-save="auth()->user()?->can('avis.ecrire') ?? false"
            save-key="avis-source"
            :panels="1 + count($linked)"
        >
            <x-slot:linked>
                @if (in_array('editions', $linked, true))
                    <x-ui.drawer-panel :title="__('drawer.editions')" close="closeLinked('editions')">
                        @forelse ($sourceEditions as $edition)
                            <p class="border-b border-gray-100 py-2 text-sm dark:border-white/10">{{ $edition->title ?: __('ui.not_written') }} @if ($edition->number) — {{ __('n° :number', ['number' => $edition->number]) }} @endif</p>
                        @empty
                            <p class="text-sm text-gray-500">{{ __('Aucune édition pour cette source.') }}</p>
                        @endforelse
                    </x-ui.drawer-panel>
                @endif
                @if (in_array('sightings', $linked, true))
                    <x-ui.drawer-panel :title="__('drawer.sightings')" close="closeLinked('sightings')">
                        @forelse ($sourceSightings as $sighting)
                            <button type="button" class="block w-full border-b border-gray-100 py-2 text-left text-sm hover:underline dark:border-white/10" wire:click="showNotice({{ $sighting->notice_id }})">{{ $sighting->notice?->object }}</button>
                        @empty
                            <p class="text-sm text-gray-500">{{ __('Aucun avis repéré.') }}</p>
                        @endforelse
                    </x-ui.drawer-panel>
                @endif
            </x-slot:linked>
            <x-slot:rail>
                @if ($editingId)
                    <x-ui.drawer-rail-button icon="document" :label="__('drawer.editions')" :count="$sourceEditions->count()" :active="in_array('editions', $linked, true)" wire:click="toggleLinked('editions')" />
                    <x-ui.drawer-rail-button icon="bell" :label="__('drawer.sightings')" :count="$sourceSightings->count()" :active="in_array('sightings', $linked, true)" wire:click="toggleLinked('sightings')" />
                    @if ($editingId)
                        @can('avis.supprimer')
                            <x-ui.drawer-rail-divider />
                            <x-ui.drawer-rail-button icon="trash" tone="danger" :label="__('confirm.delete')" wire:click="delete({{ $editingId }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $name]) }}" data-vm-confirm-title="{{ __('confirm.title') }}" />
                        @endcan
                    @endif
                @endif
            </x-slot:rail>
            <form id="add-source-form" class="grid gap-4" wire:submit="store">
                <x-ui.field :label="__('Nom')">
                    <x-ui.input type="text" wire:model="name" required />
                </x-ui.field>
                @error('name') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                <x-ui.field :label="__('URL')">
                    <x-ui.input type="url" wire:model="url" placeholder="https://" required />
                </x-ui.field>
                @error('url') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                <x-ui.field :label="__('Catégorie')">
                    <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="category" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->value }}">{{ \App\Support\CollectionLabels::category($category) }}</option>
                        @endforeach
                    </select>
                </x-ui.field>
                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="official" class="rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                    {{ __('Cette source fait foi') }}
                </label>
            </form>
        </x-ui.drawer>
    @endif
</div>

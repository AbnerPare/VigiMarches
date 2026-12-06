@php
    use App\Models\RelaisReport;

    $stateLabels = [
        RelaisReport::RECEIVED => [__('À traiter'), 'warning'],
        RelaisReport::DUPLICATE => [__('Doublon possible'), 'gray'],
        RelaisReport::VALIDATED => [__('Validé'), 'success'],
        RelaisReport::REJECTED => [__('Rejeté'), 'danger'],
    ];
    $canDelete = auth()->user()?->can('relais.supprimer') ?? false;
@endphp

<div>
    <x-ui.page-header heading="{{ __('screens.validate_relays') }}" :badge="__(':count à traiter', ['count' => $pendingCount])">
        @can('relais.ecrire')
            <x-slot:actions>
                <x-ui.icon-button tooltip="{{ __('Transmettre un avis') }}" wire:click="create">
                    <x-ui.icon name="plus" />
                </x-ui.icon-button>
            </x-slot:actions>
        @endcan
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        {{ __('Chaque photo envoyée depuis le terrain attend ici. Valider ouvre la fiche : complétez l’objet, l’autorité et la date limite, et l’avis rejoint la liste des avis avec la source « Relais terrain ». Une photo déjà reçue avec le même lieu et la même note est marquée doublon possible.') }}
    </p>

    @if ($status && ! $drawer)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10" role="status">{{ $status }}</p>
    @endif

    <x-ui.list-toolbar class="mt-4">
        <x-slot:tools>
            <label class="list-filter-row__select">
                <span class="sr-only">{{ __('ui.all_statuses') }}</span>
                <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model.live="state" data-select2-clear="false" data-select2-search="false">
                    <option value="a_traiter">{{ __('À traiter') }}</option>
                    <option value="{{ RelaisReport::VALIDATED }}">{{ __('Validés') }}</option>
                    <option value="{{ RelaisReport::REJECTED }}">{{ __('Rejetés') }}</option>
                    <option value="{{ RelaisReport::DUPLICATE }}">{{ __('Doublons possibles') }}</option>
                    <option value="">{{ __('ui.all_statuses') }}</option>
                </select>
            </label>
            <label class="list-filter-row__search">
                <span class="sr-only">{{ __('ui.search') }}</span>
                <x-ui.input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('ui.search') }}" />
            </label>
        </x-slot:tools>
    </x-ui.list-toolbar>

    <x-ui.panel class="mt-4" flush>
        <x-ui.list :layout="$this->lists['relais']">
            @forelse ($reports as $report)
                @php
                    [$stateLabel, $stateTone] = $stateLabels[$report->status] ?? $stateLabels[RelaisReport::RECEIVED];
                    $pending = $report->isPending();
                @endphp
                <x-ui.list-row wire:key="relais-{{ $report->id }}" :class="Arr::toCssClasses(['bg-green-50/60 dark:bg-green-900/10' => $drawer && $editingId === $report->id])">
                    <x-slot:primary>
                        <x-ui.list-cell col="photo">
                            <button type="button" class="block size-12 overflow-hidden rounded-md bg-gray-100 ring-1 ring-gray-950/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-600 dark:bg-white/10 dark:ring-white/10" wire:click="open({{ $report->id }})" aria-label="{{ __('Ouvrir le relais :name', ['name' => $report->place ?: '#'.$report->id]) }}">
                                <img src="{{ route('relais.photo', $report) }}" alt="" loading="lazy" class="size-full object-cover" onerror="this.remove()">
                            </button>
                        </x-ui.list-cell>
                        <x-ui.list-cell col="place">
                            <button type="button" class="text-left font-medium text-gray-950 hover:underline dark:text-white" wire:click="open({{ $report->id }})">{{ $report->place ?: __('Lieu non écrit') }}</button>
                            <div class="line-clamp-2 text-gray-500">{{ $report->note ?: ($report->read_text ?: __('Note non écrite')) }}</div>
                        </x-ui.list-cell>
                    </x-slot:primary>
                    <x-ui.list-cell col="received" class="text-gray-700 dark:text-gray-200">
                        {{ ($report->captured_at ?? $report->created_at)?->timezone(config('vigimarches.timezone'))->format('d M Y H:i') }}
                    </x-ui.list-cell>
                    <x-ui.list-cell col="state">
                        <x-ui.badge :tone="$stateTone">{{ $stateLabel }}</x-ui.badge>
                        @if ($report->status === RelaisReport::DUPLICATE && $report->original)
                            <div class="mt-1 text-xs text-gray-500">{{ __('Comme le relais du :date', ['date' => $report->original->created_at?->format('d M')]) }}</div>
                        @endif
                    </x-ui.list-cell>
                    <x-ui.list-cell col="notice" class="text-gray-700 dark:text-gray-200">
                        @if ($report->notice)
                            <button type="button" class="line-clamp-2 text-left hover:underline" wire:click="showNotice({{ $report->notice->id }})">{{ $report->notice->object }}</button>
                        @else
                            <span class="text-gray-400">{{ __('Aucun') }}</span>
                        @endif
                    </x-ui.list-cell>
                    <x-slot:actions>
                        @if ($pending)
                            <x-ui.icon-button tooltip="{{ __('Valider et créer l’avis') }}" wire:click="open({{ $report->id }})">
                                <x-ui.icon name="check" />
                            </x-ui.icon-button>
                            <x-ui.icon-button tooltip="{{ __('Rejeter') }}" wire:click="reject({{ $report->id }})" data-vm-confirm="{{ __('La photo reste dans l’historique, sans créer d’avis.') }}" data-vm-confirm-title="{{ __('Rejeter ce relais ?') }}">
                                <x-ui.icon name="no-symbol" />
                            </x-ui.icon-button>
                        @else
                            <x-ui.icon-button tooltip="{{ __('Voir le relais') }}" wire:click="open({{ $report->id }})">
                                <x-ui.icon name="pencil" />
                            </x-ui.icon-button>
                        @endif
                        @if ($canDelete)
                            <x-ui.icon-button tone="danger" tooltip="{{ __('Supprimer') }}" wire:click="delete({{ $report->id }})" data-vm-confirm="{{ __('La photo est supprimée. Un avis déjà créé reste dans la liste des avis, sans la source relais.') }}" data-vm-confirm-title="{{ __('Supprimer ce relais ?') }}">
                                <x-ui.icon name="trash" />
                            </x-ui.icon-button>
                        @endif
                    </x-slot:actions>
                </x-ui.list-row>
            @empty
                <x-ui.empty>{{ $state === 'a_traiter' ? __('Aucun relais à traiter.') : __('Aucun relais.') }}</x-ui.empty>
            @endforelse
        </x-ui.list>
        <x-ui.pagination :paginator="$reports" />
    </x-ui.panel>

    @if ($drawer && $editingId === null)
        <x-ui.drawer
            wire:key="relais-create-drawer"
            :title="__('Transmettre un avis')"
            close="$wire.closeDrawer()"
            save="save"
            :can-save="auth()->user()?->can('relais.ecrire') ?? false"
            save-key="relais-create"
        >
            <form id="relais-create-form" class="grid gap-4" wire:submit="save">
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('Pour un avis reçu par WhatsApp ou rapporté à la main. Sur le terrain, les relais utilisent le formulaire mobile, qui fonctionne sans réseau.') }}</p>
                <div>
                    <span class="block text-sm font-medium text-gray-700 dark:text-gray-300" id="relais-create-photo-label">{{ __('Photo de l’avis') }}</span>
                    <label class="relative mt-1 flex cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-gray-300 bg-white px-4 py-6 text-center transition hover:border-green-600 hover:bg-green-50 focus-within:border-green-600 focus-within:ring-2 focus-within:ring-green-600/30 dark:border-white/20 dark:bg-white/5 dark:hover:border-green-400 dark:hover:bg-green-500/10">
                        <input class="sr-only" type="file" accept="image/*" wire:model="photo" aria-labelledby="relais-create-photo-label">
                        @if ($photo && method_exists($photo, 'isPreviewable') && $photo->isPreviewable())
                            <img src="{{ $photo->temporaryUrl() }}" alt="{{ __('Aperçu de la photo de l’avis') }}" class="max-h-48 rounded-md object-contain ring-1 ring-gray-950/10 dark:ring-white/10">
                        @else
                            <span class="flex size-12 items-center justify-center rounded-full bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-300">
                                <svg class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" /></svg>
                            </span>
                        @endif
                        <span class="text-sm font-semibold text-gray-900 dark:text-white" wire:loading.remove wire:target="photo">{{ $photo ? __('Changer de photo') : __('Choisir une photo') }}</span>
                        <span class="text-sm font-semibold text-gray-900 dark:text-white" wire:loading wire:target="photo">{{ __('Chargement…') }}</span>
                        <span class="max-w-full truncate text-xs text-gray-500 dark:text-gray-400">{{ $photo ? $photo->getClientOriginalName() : __('JPEG, PNG, WebP ou HEIC, 12 Mo au plus') }}</span>
                    </label>
                    @error('photo') <p class="mt-1 text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <x-ui.field :label="__('Lieu')">
                    <x-ui.input type="text" wire:model="place" placeholder="{{ __('Ex. Mairie de Koudougou') }}" />
                </x-ui.field>
                @error('place') <p class="text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                <x-ui.field :label="__('Note')">
                    <x-ui.textarea wire:model="note" rows="3" placeholder="{{ __('Objet, date limite ou tout détail utile') }}"></x-ui.textarea>
                </x-ui.field>
                @error('note') <p class="text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
            </form>
        </x-ui.drawer>
    @endif

    @if ($drawer && $editing)
        @php
            $editingPending = $editing->isPending();
            [$editingLabel, $editingTone] = $stateLabels[$editing->status] ?? $stateLabels[RelaisReport::RECEIVED];
        @endphp
        <x-ui.drawer
            wire:key="relais-drawer"
            :title="$editingPending ? __('Valider le relais') : __('Relais')"
            :subtitle="$editing->place ?: __('Lieu non écrit')"
            close="$wire.closeDrawer()"
            :save="$editingPending ? 'save' : null"
            save-key="relais"
        >
            <x-slot:rail>
                @if ($editing->notice)
                    <x-ui.drawer-rail-button icon="document" :label="__('Ouvrir l’avis')" wire:click="showNotice({{ $editing->notice->id }})" />
                @endif
                @if ($editingPending)
                    <x-ui.drawer-rail-button
                        icon="no-symbol"
                        :label="__('Rejeter')"
                        wire:click="reject({{ $editing->id }})"
                        data-vm-confirm="{{ __('La photo reste dans l’historique, sans créer d’avis.') }}"
                        data-vm-confirm-title="{{ __('Rejeter ce relais ?') }}"
                    />
                @endif
                @if ($canDelete)
                    <x-ui.drawer-rail-divider />
                    <x-ui.drawer-rail-button
                        icon="trash"
                        tone="danger"
                        :label="__('Supprimer')"
                        wire:click="delete({{ $editing->id }})"
                        data-vm-confirm="{{ __('La photo est supprimée. Un avis déjà créé reste dans la liste des avis, sans la source relais.') }}"
                        data-vm-confirm-title="{{ __('Supprimer ce relais ?') }}"
                    />
                @endif
            </x-slot:rail>

            @if ($status)
                <p class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 dark:bg-green-900/30 dark:text-green-200" role="status">{{ $status }}</p>
            @endif

            <section class="mb-4 rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-950 dark:ring-white/10" aria-label="{{ __('Photo reçue') }}">
                <a href="{{ route('relais.photo', $editing) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-md bg-gray-100 dark:bg-white/5">
                    <img src="{{ route('relais.photo', $editing) }}" alt="{{ __('Photo envoyée par le relais') }}" class="max-h-80 w-full object-contain" onerror="this.closest('a').replaceWith(Object.assign(document.createElement('p'), { className: 'text-sm text-gray-500', textContent: @js(__('Aperçu indisponible pour ce format de photo.')) }))">
                </a>
                <dl class="mt-3 grid gap-2 text-sm">
                    <div class="flex flex-wrap justify-between gap-2">
                        <dt class="text-gray-500">{{ __('Statut') }}</dt>
                        <dd><x-ui.badge :tone="$editingTone">{{ $editingLabel }}</x-ui.badge></dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-2">
                        <dt class="text-gray-500">{{ __('Reçu le') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ ($editing->captured_at ?? $editing->created_at)?->timezone(config('vigimarches.timezone'))->format('d M Y H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">{{ __('Note du relais') }}</dt>
                        <dd class="mt-1 whitespace-pre-line text-gray-900 dark:text-gray-100">{{ $editing->note ?: __('Note non écrite') }}</dd>
                    </div>
                    @if ($editing->read_text)
                        <div>
                            <dt class="text-gray-500">{{ __('Texte lu sur la photo') }}</dt>
                            <dd class="mt-1 max-h-40 overflow-y-auto whitespace-pre-line text-gray-900 dark:text-gray-100">{{ $editing->read_text }}</dd>
                        </div>
                    @endif
                    @if ($editing->status === RelaisReport::DUPLICATE && $editing->original)
                        <div class="rounded-md bg-amber-50 px-3 py-2 text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">
                            {{ __('Même lieu et même note qu’un relais du :date.', ['date' => $editing->original->created_at?->format('d M Y')]) }}
                            {{ $editing->original->notice ? __('Les champs reprennent son avis : valider ajoute cette photo au même avis.') : __('Rejetez-le s’il s’agit du même avis.') }}
                        </div>
                    @endif
                </dl>
            </section>

            @if ($editingPending)
                <form id="relais-form" class="grid gap-4" wire:submit="save">
                    <x-ui.field :label="__('Objet de l’avis')">
                        <x-ui.textarea wire:model="object" rows="3" required></x-ui.textarea>
                    </x-ui.field>
                    @error('object') <p class="text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                    <x-ui.field :label="__('Type')">
                        <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model="kind" data-select2-search="false">
                            <option value="avis">{{ __('Avis') }}</option>
                            <option value="rectificatif">{{ __('Rectificatif') }}</option>
                            <option value="annulation">{{ __('Annulation') }}</option>
                            <option value="report">{{ __('Report') }}</option>
                            <option value="resultat">{{ __('Résultat') }}</option>
                        </select>
                    </x-ui.field>
                    <x-ui.field :label="__('Autorité contractante')">
                        <x-ui.input type="text" wire:model="authority" placeholder="{{ __('Ex. Mairie de Bobo-Dioulasso') }}" />
                    </x-ui.field>
                    <x-ui.field :label="__('Référence')">
                        <x-ui.input type="text" wire:model="reference" placeholder="{{ __('Si elle est écrite sur l’affiche') }}" />
                    </x-ui.field>
                    <p class="-mt-2 text-xs text-gray-500">{{ __('Avec la même référence qu’un avis déjà collecté, la photo s’ajoute à cet avis au lieu d’en créer un second.') }}</p>
                    <x-ui.field :label="__('Date limite de dépôt')">
                        <x-ui.input type="date" wire:model="deadlineOn" />
                    </x-ui.field>
                    @error('deadline_on') <p class="text-sm text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                </form>
            @elseif ($editing->notice)
                <p class="text-sm text-gray-700 dark:text-gray-300">
                    {{ __('Avis créé :') }}
                    <button type="button" class="font-medium text-gray-950 hover:underline dark:text-white" wire:click="showNotice({{ $editing->notice->id }})">{{ $editing->notice->object }}</button>
                </p>
            @endif
        </x-ui.drawer>
    @endif
</div>

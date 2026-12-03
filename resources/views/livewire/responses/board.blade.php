<div x-data="{ q: '', section: 'responses', state: '' }">
    <x-ui.page-header heading="{{ __('nav.reponses') }}" :badge="__('ui.files_count', ['count' => $responseCount])">
        <x-slot:actions>
            @can('reponses.ecrire')
                <x-ui.icon-button tooltip="{{ __('screens.prepare_response') }}" wire:click="create">
                    <x-ui.icon name="plus" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        La réponse de {{ $company->name }} reprend le titre, les références, les CV et les prix écrits dans le coffre.
        L’offre technique n’est pas rédigée : aucune expérience n’est ajoutée.
        {{ __('screens.response_tax') }}
        Un PDF sans couche de texte reste illisible.
        {{ __('screens.response_block') }}
        La signature et le dépôt restent humains. La sortie est un document Word.
    </p>

    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif

    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Proposées" :value="$proposedCount" />
        <x-ui.stat label="Validées" :value="$validatedCount" />
        <x-ui.stat label="Manques" :value="$gapCount" />
        <x-ui.stat label="Inscriptions" :value="$registrationCount" />
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg bg-white p-1 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" role="tablist">
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'responses'" :class="section === 'responses' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'responses'">Réponses</button>
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'registrations'" :class="section === 'registrations' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'registrations'">Inscriptions</button>
        </div>
        <div class="list-filter-row" x-show="section === 'responses'" x-cloak>
            <label class="list-filter-row__select">
                <span class="sr-only">{{ __('ui.status') }}</span>
                <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="state = $event.target.value">
                    <option value="">{{ __('ui.all_statuses') }}</option>
                    <option value="proposee">Proposée</option>
                    <option value="validee">Validée</option>
                    <option value="manques">Avec manques</option>
                </select>
            </label>
            <label class="list-filter-row__search">
                <span class="sr-only">{{ __('ui.search') }}</span>
                <x-ui.input type="search" x-model="q" placeholder="{{ __('ui.search') }}" />
            </label>
        </div>
    </div>

    <x-ui.panel class="mt-4" flush x-show="section === 'responses'" x-cloak>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[52rem] text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-3">Réponse</th>
                        <th class="px-3 py-3">{{ __('ui.status') }}</th>
                        <th class="px-3 py-3">Manques</th>
                        <th class="px-3 py-3 text-right">{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($responses as $response)
                        @php $missing = is_array($response->gaps) && $response->gaps !== []; @endphp
                        <tr class="align-top" wire:key="response-{{ $response->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!state || (state === 'manques' ? {{ $missing ? 'true' : 'false' }} : state === '{{ $response->status }}'))">
                            <td class="px-3 py-3">
                                <div class="font-medium text-gray-950 dark:text-white">
                                    @can('reponses.ecrire')
                                        <button type="button" class="font-medium hover:underline" wire:click="edit({{ $response->id }})">{{ $response->title }}</button>
                                    @else
                                        {{ $response->title }}
                                    @endcan
                                </div>
                                @if ($response->notice)
                                    <div class="mt-1 text-gray-500">{{ $response->notice->object }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if ($response->status === 'validee')
                                    <x-ui.badge tone="success">Validée</x-ui.badge>
                                @else
                                    <x-ui.badge tone="warning">Proposée</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if ($missing)
                                    <ul class="space-y-1 text-red-700 dark:text-red-400">
                                        @foreach ($response->gaps as $gap)
                                            <li>{{ $gap }}</li>
                                        @endforeach
                                    </ul>
                                @else
                                    <span class="text-gray-500">Aucun manque relevé.</span>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex justify-end gap-1">
                                    @if ($response->document_path)
                                        <x-ui.icon-button tooltip="{{ __('ui.download') }}" href="{{ url('/reponses/'.$response->id.'/document') }}">
                                            <x-ui.icon name="download" />
                                        </x-ui.icon-button>
                                    @endif
                                    @can('reponses.ecrire')
                                        <x-ui.icon-button tooltip="{{ __('screens.edit') }}" wire:click="edit({{ $response->id }})">
                                            <x-ui.icon name="pencil" />
                                        </x-ui.icon-button>
                                    @endcan
                                    @can('reponses.supprimer')
                                        <x-ui.icon-button tone="danger" tooltip="{{ __('confirm.delete') }}" wire:click="delete({{ $response->id }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $response->title]) }}" data-vm-confirm-title="{{ __('confirm.title') }}">
                                            <x-ui.icon name="trash" />
                                        </x-ui.icon-button>
                                    @endcan
                                    @if ($response->status !== 'validee' && ! $missing)
                                        @can('reponses.valider')
                                            <x-ui.icon-button tooltip="{{ __('ui.validate') }}" wire:click="validateResponse({{ $response->id }})" wire:loading.attr="disabled">
                                                <x-ui.icon name="check" />
                                            </x-ui.icon-button>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-3 py-8 text-sm text-gray-500" colspan="4">Aucune réponse préparée. Le texte de l’avis, ou un PDF qui contient déjà du texte, se dépose ici.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$responses" />
    </x-ui.panel>

    @can('reponses.ecrire')
        @if ($drawer)
            @php $showNotice = $editingId && $noticeId && in_array('notice', $linked, true); @endphp
            <x-ui.drawer
                wire:key="response-drawer-{{ $editingId ?? 'new' }}"
                :title="$editingId ? __('screens.edit') : __('screens.prepare_response')"
                :subtitle="$title"
                close="$wire.closeDrawer()"
                save="save"
                save-key="reponses"
                :panels="1 + ($showNotice ? 1 : 0)"
            >
                <x-slot:linked>
                    @if ($showNotice)
                        <livewire:drawers.notice-panel :notice-id="(int) $noticeId" wire:key="response-notice-{{ $noticeId }}" />
                    @endif
                </x-slot:linked>
                <x-slot:rail>
                    @if ($noticeId)
                        <x-ui.drawer-rail-button icon="document" :label="__('drawer.notice')" :active="$showNotice" wire:click="toggleLinked('notice')" />
                    @endif
                    @if ($editingId)
                        @can('reponses.valider')
                            <x-ui.drawer-rail-button icon="check" :label="__('ui.validate')" wire:click="validateResponse({{ $editingId }})" />
                        @endcan
                        @can('reponses.supprimer')
                            <x-ui.drawer-rail-divider />
                            <x-ui.drawer-rail-button icon="trash" tone="danger" :label="__('confirm.delete')" wire:click="delete({{ $editingId }})" data-vm-confirm="{{ __('confirm.delete_named', ['name' => $title]) }}" data-vm-confirm-title="{{ __('confirm.title') }}" />
                        @endcan
                    @endif
                </x-slot:rail>
                <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">Le texte collé est lu en premier. Un fichier sans texte lisible est signalé comme un manque.</p>
                <form id="response-form" class="grid gap-4" wire:submit="save">
                    <x-ui.field label="Avis lié">
                        <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" wire:model.live="noticeId">
                            <option value="">Aucun</option>
                            @foreach ($notices as $notice)
                                <option value="{{ $notice->id }}">{{ $notice->object }}</option>
                            @endforeach
                        </select>
                    </x-ui.field>
                    <x-ui.field label="Titre">
                        <x-ui.input wire:model="title" required />
                    </x-ui.field>
                    @error('title') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                    <x-ui.field label="Texte de l’avis">
                        <x-ui.textarea rows="5" wire:model="sourceText" />
                    </x-ui.field>
                    <x-ui.field label="Ou un fichier PDF">
                        <input class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium dark:text-gray-300 dark:file:bg-white/10 dark:file:text-white" type="file" wire:model="file">
                    </x-ui.field>
                    @error('file') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                </form>
            </x-ui.drawer>
        @endif
    @endcan

    <div x-show="section === 'registrations'" x-cloak>
        <x-ui.panel class="mt-4" title="{{ __('screens.registration_notices') }}">
            <p class="text-sm text-gray-600 dark:text-gray-400">Seuls les avis qui parlent d’inscription, de répertoire ou de base de données sont proposés. Les domaines viennent du profil lorsqu’ils sont écrits dans l’avis.</p>
            <ul class="mt-4 divide-y divide-gray-100 dark:divide-white/10">
                @forelse ($candidates as $notice)
                    <li class="flex items-start justify-between gap-3 py-3" wire:key="candidate-{{ $notice->id }}">
                        <div class="font-medium text-gray-950 dark:text-white">{{ $notice->object }}</div>
                        @can('reponses.ecrire')
                            <x-ui.icon-button tooltip="{{ __('screens.prepare_registration') }}" wire:click="prepareRegistration({{ $notice->id }})" wire:loading.attr="disabled">
                                <x-ui.icon name="document" />
                            </x-ui.icon-button>
                        @endcan
                    </li>
                @empty
                    <li class="py-3 text-sm text-gray-500">Aucun avis d’inscription lu.</li>
                @endforelse
            </ul>
            <x-ui.pagination :paginator="$candidates" />
        </x-ui.panel>

        <x-ui.panel class="mt-4" title="{{ __('screens.register') }}">
            @forelse ($registrations as $registration)
                <article class="border-t border-gray-100 py-4 first:border-t-0 first:pt-0 dark:border-white/10" wire:key="registration-{{ $registration->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="font-medium text-gray-950 dark:text-white">{{ $registration->structure }}</div>
                            <div class="mt-1 text-sm text-gray-500">{{ $registration->domains === [] || $registration->domains === null ? 'Domaines : non écrits dans l’avis.' : implode(' ; ', $registration->domains) }}</div>
                        </div>
                        @can('reponses.ecrire')
                            <x-ui.icon-button type="submit" form="registration-{{ $registration->id }}" tooltip="{{ __('screens.save_filing') }}" wire:loading.attr="disabled" wire:target="updateRegistration">
                                <x-ui.icon name="check" />
                            </x-ui.icon-button>
                        @endcan
                    </div>
                    @can('reponses.ecrire')
                        <form id="registration-{{ $registration->id }}" class="mt-3 grid max-w-3xl gap-3" wire:submit="updateRegistration({{ $registration->id }})">
                            <x-ui.field label="Dépôt humain">
                                <x-ui.input type="date" wire:model="registers.{{ $registration->id }}.deposited_on" />
                            </x-ui.field>
                            <x-ui.field label="Valable jusqu’au">
                                <x-ui.input type="date" wire:model="registers.{{ $registration->id }}.valid_until" />
                            </x-ui.field>
                            <x-ui.field label="Récépissé">
                                <textarea class="block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" rows="2" wire:model="registers.{{ $registration->id }}.receipt"></textarea>
                            </x-ui.field>
                        </form>
                    @endcan
                </article>
            @empty
                <p class="text-sm text-gray-500">Aucune inscription préparée.</p>
            @endforelse
            <x-ui.pagination :paginator="$registrations" />
        </x-ui.panel>
    </div>
</div>

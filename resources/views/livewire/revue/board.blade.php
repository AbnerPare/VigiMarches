@php
    use App\Support\ReviewLabels;
    [$reviewLabel] = ReviewLabels::status($review?->status);
@endphp

<div x-data="{ q: '', section: 'notices', decision: '', channel: '' }">
    <x-ui.page-header heading="{{ __('nav.revue') }}" :badge="__('ui.notices_count', ['count' => $review->notice_count ?? 0])">
        <x-slot:actions>
            @can('revue.ecrire')
                <x-ui.icon-button tooltip="{{ __('screens.prepare_review') }}" wire:click="prepare" wire:loading.attr="disabled" wire:target="prepare">
                    <x-ui.icon name="refresh" />
                </x-ui.icon-button>
            @endcan
            @if ($review?->document_path)
                <x-ui.icon-button tooltip="{{ __('screens.download_document') }}" href="{{ url('/revue/document') }}">
                    <x-ui.icon name="download" />
                </x-ui.icon-button>
                @if ($review->status !== 'validee')
                    @can('revue.valider')
                        <x-ui.icon-button tooltip="{{ __('screens.validate_review') }}" wire:click="validateReview" wire:loading.attr="disabled">
                            <x-ui.icon name="check" />
                        </x-ui.icon-button>
                    @endcan
                @endif
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        {{ __('screens.review_intro', ['today' => $today]) }}
        Elle garde les avis retenus et ceux dont une ligne du profil est écrite dans le texte.
        Les rappels partent à 04:00 à J-10, J-5 et J-2, vers les responsables de {{ $company->name }}.
        Le courriel reste dans le journal tant qu’aucun serveur n’est configuré. WhatsApp et SMS ne partent pas tant que le canal n’est pas branché.
        Un responsable valide la revue avant qu’elle ne soit diffusée.
    </p>

    @if ($status)
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">{{ $status }}</p>
    @endif

    <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Revue" :value="$reviewLabel" />
        <x-ui.stat label="Dans le document" :value="$review->notice_count ?? 0" />
        <x-ui.stat label="À lire" :value="$proposed->count()" />
        <x-ui.stat :label="__('screens.reminders')" :value="$reminders->count()" />
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg bg-white p-1 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" role="tablist">
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'notices'" :class="section === 'notices' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'notices'">Avis</button>
            <button type="button" class="rounded-md px-3 py-1.5 text-sm font-medium" role="tab" x-on:click="section = 'reminders'" :class="section === 'reminders' ? 'bg-gray-900 text-white' : 'text-gray-600 dark:text-gray-300'" :aria-selected="section === 'reminders'">{{ __('screens.reminders') }}</button>
        </div>
        <div class="list-filter-row">
            <label class="list-filter-row__select" x-show="section === 'notices'" x-cloak>
                <span class="sr-only">Décision</span>
                <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="decision = $event.target.value">
                    <option value="">Toutes les décisions</option>
                    <option value="proposee">Proposé</option>
                    <option value="retenu">Retenu</option>
                </select>
            </label>
            <label class="list-filter-row__select" x-show="section === 'reminders'" x-cloak>
                <span class="sr-only">Canal</span>
                <select class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 focus:ring-2 focus:ring-gray-900 dark:bg-gray-950 dark:text-white dark:ring-white/15" x-on:change="channel = $event.target.value">
                    <option value="">Tous les canaux</option>
                    <option value="courriel">Courriel</option>
                    <option value="whatsapp">WhatsApp</option>
                    <option value="sms">SMS</option>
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
            <table class="w-full min-w-[48rem] text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-3">{{ __('ui.notices') }}</th>
                        <th class="px-3 py-3">Note</th>
                        <th class="px-3 py-3">Décision</th>
                        <th class="px-3 py-3">{{ __('ui.deadline') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($proposed as $qualification)
                        @php [$decisionLabel, $decisionTone] = ReviewLabels::decision($qualification->status); @endphp
                        <tr class="align-top" wire:key="revue-{{ $qualification->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!decision || decision === '{{ $qualification->status }}')">
                            <td class="px-3 py-3">
                                <div class="font-medium text-gray-950 dark:text-white">{{ $qualification->notice->object }}</div>
                                <div class="mt-1 text-gray-500">{{ $qualification->justification }}</div>
                            </td>
                            <td class="px-3 py-3">{{ $qualification->score === null ? 'Profil vide' : $qualification->score }}</td>
                            <td class="px-3 py-3"><x-ui.badge :tone="$decisionTone">{{ $decisionLabel }}</x-ui.badge></td>
                            <td class="px-3 py-3 text-gray-500">{{ $qualification->notice->deadline_on?->format('d M Y') ?: __('ui.not_written') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-3 py-8 text-sm text-gray-500" colspan="4">Rien à mettre dans la revue.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$proposed" />
    </x-ui.panel>

    <x-ui.panel class="mt-4" flush x-show="section === 'reminders'" x-cloak>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-3">Échéance</th>
                        <th class="px-3 py-3">Canal</th>
                        <th class="px-3 py-3">{{ __('ui.notices') }}</th>
                        <th class="px-3 py-3">{{ __('ui.status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($reminders as $reminder)
                        <tr class="align-top" wire:key="reminder-{{ $reminder->id }}" x-show="(!q || $el.innerText.toLowerCase().includes(q.toLowerCase())) && (!channel || channel === '{{ $reminder->channel }}')">
                            <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">J-{{ $reminder->offset_days }}</td>
                            <td class="px-3 py-3">{{ ReviewLabels::channel($reminder->channel) }}</td>
                            <td class="px-3 py-3">{{ $reminder->notice->object }}</td>
                            <td class="px-3 py-3 text-gray-500">{{ ReviewLabels::reminder($reminder->status) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-3 py-8 text-sm text-gray-500" colspan="4">Aucun rappel pour cette date. Un rappel existe seulement pour un avis retenu dont la date limite tombe dans 10, 5 ou 2 jours.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$reminders" />
    </x-ui.panel>
</div>

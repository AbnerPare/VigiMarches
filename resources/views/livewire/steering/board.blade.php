@php
    $number = static fn (int|float $value): string => number_format($value, 0, ',', ' ');
    $card = 'rounded-2xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10';
    $segmentButton = 'rounded-md px-2.5 py-1 text-xs font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600';
    $segmentOn = 'bg-white text-gray-950 shadow-sm dark:bg-gray-700 dark:text-white';
    $segmentOff = 'text-gray-600 hover:text-gray-950 dark:text-gray-400 dark:hover:text-white';
    $hasPrevious = $window['previousStart'] !== null;
    $stages = collect($funnel)->keyBy('key');
    $won = $stages['won'];
    $responses = $stages['responses'];
    $results = $success['won'] + $success['lost'] + $success['fruitless'];
    $waiting = $pending['lateTasks'] + $pending['toValidate'] + $pending['deadlineCount'] + $pending['vaultExpired'];
    $reference = max(1, ...$stages->pluck('count')->all());
@endphp

<div>
    <x-ui.page-header heading="{{ __('nav.pilotage') }}" :badge="$company->name">
        <x-slot:actions>
            <x-ui.icon-button tooltip="{{ __('Télécharger le rapport Word') }}" href="{{ url('/pilotage/export').'?'.http_build_query(['periode' => $period]) }}">
                <x-ui.icon name="download" />
            </x-ui.icon-button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-3 flex flex-wrap items-end justify-between gap-3">
        <p class="max-w-2xl text-sm text-gray-600 dark:text-gray-400">
            {{ __('Performance commerciale de :company. Chaque chiffre est compté sur les données enregistrées ; un taux sans base reste vide.', ['company' => $company->name]) }}
        </p>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
            <p class="text-xs text-gray-500 tabular-nums">{{ $window['label'] }}</p>
            <div class="inline-flex rounded-lg bg-gray-100 p-0.5 dark:bg-white/5" role="group" aria-label="{{ __('Période') }}">
                @foreach ($periods as $key => $label)
                    <button type="button" wire:click="$set('period', '{{ $key }}')" aria-pressed="{{ $period === $key ? 'true' : 'false' }}" class="{{ $segmentButton }} {{ $period === $key ? $segmentOn : $segmentOff }}">{{ $label }}</button>
                @endforeach
            </div>
        </div>
    </div>

    <div wire:loading.class="opacity-60" wire:target="period" class="transition-opacity">
        {{-- Key figures --}}
        <section class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Indicateurs clés') }}">
            @foreach ([
                [__('Marchés gagnés'), $number($won['count']), $won['delta'], 'thumb-up', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300', $results > 0 ? __(':count résultat(s) publiés sur la période', ['count' => $number($results)]) : __('Aucun résultat sur la période')],
                [__('Taux de réussite'), $success['rate'] === null ? '—' : $success['rate'].' %', $success['rate'] !== null && $success['previousRate'] !== null ? $success['rate'] - $success['previousRate'] : null, 'check', 'bg-sky-50 text-sky-700 dark:bg-sky-400/10 dark:text-sky-300', $success['decided'] > 0 ? __('Gagnés sur :count attribués ou rejetés', ['count' => $number($success['decided'])]) : __('Aucun marché attribué ou rejeté')],
                [__('Réponses préparées'), $number($responses['count']), $responses['delta'], 'document', 'bg-violet-50 text-violet-700 dark:bg-violet-400/10 dark:text-violet-300', $stages['decided']['count'] > 0 ? __(':count décision(s) de répondre', ['count' => $number($stages['decided']['count'])]) : __('Aucune décision de répondre')],
                [__('À traiter'), $number($waiting), null, 'bell', $waiting > 0 ? 'bg-rose-50 text-rose-700 dark:bg-rose-400/10 dark:text-rose-300' : 'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-300', $waiting > 0 ? __('Retards, validations, dates et pièces') : __('Rien en attente aujourd’hui')],
            ] as [$label, $value, $delta, $icon, $tone, $hint])
                <article class="{{ $card }} flex items-start gap-4 p-5">
                    <span class="{{ $tone }} flex size-11 shrink-0 items-center justify-center rounded-xl">
                        <x-ui.icon :name="$icon" class="size-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $label }}</p>
                        <p class="mt-1 flex items-baseline gap-2">
                            <span class="text-3xl font-bold tracking-tight text-gray-950 tabular-nums dark:text-white">{{ $value }}</span>
                            @if ($delta !== null && $delta !== 0)
                                <span @class([
                                    'rounded-full px-1.5 py-0.5 text-xs font-semibold tabular-nums',
                                    'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300' => $delta > 0,
                                    'bg-rose-50 text-rose-700 dark:bg-rose-400/10 dark:text-rose-300' => $delta < 0,
                                ]) title="{{ __('Par rapport à la période précédente') }}">{{ $delta > 0 ? '↑ +' : '↓ ' }}{{ $delta }}{{ $label === __('Taux de réussite') ? ' '.__('pts') : '' }}<span class="sr-only"> {{ __('par rapport à la période précédente') }}</span></span>
                            @endif
                        </p>
                        <p class="mt-1 truncate text-xs text-gray-500">{{ $hint }}</p>
                    </div>
                </article>
            @endforeach
        </section>

        {{-- Funnel --}}
        <section class="{{ $card }} mt-6 p-5" aria-labelledby="funnel-title">
            <h2 id="funnel-title" class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Entonnoir commercial') }}</h2>
            <p class="text-sm text-gray-500">{{ $hasPrevious ? __('Le pourcentage est la part de l’étape précédente sur la même période, la flèche compare à la période précédente.') : __('Le pourcentage est la part de l’étape précédente sur la même période.') }}</p>
            <ol class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5" role="list">
                @foreach ($funnel as $stage)
                    <li class="rounded-xl bg-gray-50 p-4 dark:bg-white/5">
                        <span class="block text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $loop->iteration }}. {{ $stage['label'] }}</span>
                        <span class="mt-2 flex flex-wrap items-baseline gap-x-2 gap-y-1">
                            <span class="text-2xl font-bold tracking-tight text-gray-950 tabular-nums dark:text-white">{{ $number($stage['count']) }}</span>
                            @if ($stage['rate'] !== null)
                                <span class="rounded-full bg-white px-1.5 py-0.5 text-xs font-medium tabular-nums text-gray-700 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10" title="{{ __('Part de l’étape précédente') }}">{{ $stage['rate'] }} %</span>
                            @endif
                            @if ($stage['delta'] !== null && $stage['delta'] !== 0)
                                <span @class(['text-xs font-semibold tabular-nums', 'text-emerald-700 dark:text-emerald-400' => $stage['delta'] > 0, 'text-rose-700 dark:text-rose-400' => $stage['delta'] < 0]) title="{{ __('Période précédente : :count', ['count' => $stage['previous']]) }}">
                                    {{ $stage['delta'] > 0 ? '↑ +' : '↓ ' }}{{ $stage['delta'] }}
                                </span>
                            @endif
                        </span>
                        <span class="mt-3 block h-1.5 overflow-hidden rounded-full bg-gray-200/70 dark:bg-white/10">
                            <span class="block h-full rounded-full bg-[#143028] dark:bg-emerald-400" style="width: {{ $stage['count'] > 0 ? max(2, round($stage['count'] / $reference * 100, 2)) : 0 }}%"></span>
                        </span>
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            {{-- Results --}}
            <section class="{{ $card }} p-5" aria-labelledby="results-title">
                <h2 id="results-title" class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Résultats des réponses') }}</h2>
                <p class="text-sm text-gray-500">
                    {{ __('Résultats publiés sur la période.') }}
                    @if ($can['outcomes'])
                        <a href="{{ url('/resultats') }}" class="font-medium text-gray-700 underline decoration-gray-300 underline-offset-2 hover:text-gray-950 dark:text-gray-300 dark:decoration-white/20 dark:hover:text-white">{{ __('Voir les résultats') }}</a>
                    @endif
                </p>
                @if ($results === 0)
                    <x-ui.empty class="mt-4">{{ __('Aucun résultat publié sur la période.') }}</x-ui.empty>
                @else
                    <div class="mt-4 flex h-3 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5" role="img" aria-label="{{ __(':won gagnés, :lost rejetés, :fruitless infructueux', ['won' => $success['won'], 'lost' => $success['lost'], 'fruitless' => $success['fruitless']]) }}">
                        @foreach ([['won', 'bg-emerald-500'], ['lost', 'bg-rose-500'], ['fruitless', 'bg-gray-400 dark:bg-gray-500']] as [$key, $color])
                            @if ($success[$key] > 0)
                                <span class="{{ $color }} h-full" style="width: {{ round($success[$key] / $results * 100, 2) }}%"></span>
                            @endif
                        @endforeach
                    </div>
                    <dl class="mt-3 grid grid-cols-3 gap-3 text-sm">
                        @foreach ([[__('Gagnés'), 'won', 'bg-emerald-500'], [__('Rejetés'), 'lost', 'bg-rose-500'], [__('Infructueux'), 'fruitless', 'bg-gray-400 dark:bg-gray-500']] as [$label, $key, $color])
                            <div>
                                <dt class="flex items-center gap-1.5 text-gray-500"><span class="size-2 rounded-full {{ $color }}"></span>{{ $label }}</dt>
                                <dd class="mt-0.5 text-lg font-semibold tabular-nums text-gray-950 dark:text-white">{{ $number($success[$key]) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <h3 class="mt-5 text-sm font-semibold text-gray-950 dark:text-white">{{ __('Motifs de rejet écrits') }}</h3>
                    @if ($success['motives'] === [])
                        <p class="mt-2 text-sm text-gray-500">{{ __('Aucun motif écrit sur les résultats rejetés.') }}</p>
                    @else
                        <x-charts.bars class="mt-3" :rows="$success['motives']" :unit="__('rejets')" />
                    @endif
                @endif
            </section>

            {{-- Decisions --}}
            <section class="{{ $card }} p-5" aria-labelledby="decisions-title">
                <h2 id="decisions-title" class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Décisions prises') }}</h2>
                <p class="text-sm text-gray-500">{{ __('Répartition des décisions sur la période.') }}</p>
                @if ($decisions === [])
                    <x-ui.empty class="mt-4">{{ __('Aucune décision sur la période.') }}</x-ui.empty>
                @else
                    <x-charts.bars class="mt-4" :rows="$decisions" :unit="__('décisions')" />
                @endif
            </section>
        </div>

        {{-- Trend --}}
        <section class="{{ $card }} mt-6 p-5" aria-labelledby="trend-title">
            <h2 id="trend-title" class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Évolution sur douze mois') }}</h2>
            <p class="text-sm text-gray-500">{{ __('Par mois, quelle que soit la période choisie.') }}</p>
            @if ($trend['max'] === 0)
                <x-ui.empty class="mt-4">{{ __('Aucune décision, réponse ou attribution sur les douze derniers mois.') }}</x-ui.empty>
            @else
                <x-charts.grouped-columns class="mt-4" :months="$trend['months']" :series="$trend['series']" :max="$trend['max']" :caption="__('Décisions de répondre, réponses préparées et marchés gagnés par mois')" />
            @endif
        </section>
    </div>

    {{-- Pending work, independent of the period --}}
    <section class="mt-8" aria-labelledby="pending-title">
        <h2 id="pending-title" class="text-base font-semibold text-gray-950 dark:text-white">{{ __('À traiter maintenant') }}</h2>
        <p class="text-sm text-gray-500">{{ __('Situation au :date, quelle que soit la période.', ['date' => $today->locale(app()->getLocale())->isoFormat('D MMMM YYYY')]) }}</p>
        <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            @php
                $blocks = [
                    [__('Tâches en retard'), $pending['lateTasks'], 'calendar', $can['tasks'] ? url('/travail') : null, __('Aucune tâche en retard.'), 'tasks'],
                    [__('Réponses à valider'), $pending['toValidate'], 'document', $can['responses'] ? url('/reponses') : null, __('Aucune réponse en attente de validation.'), null],
                    [__('Dates limites sous 7 jours'), $pending['deadlineCount'], 'bell', $can['notices'] ? url('/avis') : null, __('Aucun avis retenu à remettre sous 7 jours.'), 'deadlines'],
                    [__('Pièces du coffre'), $pending['vaultExpired'] + $pending['vaultSoon'], 'lock', $can['vault'] ? url('/coffre') : null, __('Aucune pièce expirée ou qui expire sous 30 jours.'), $can['vault'] ? 'vault' : null],
                ];
            @endphp
            @foreach ($blocks as [$title, $total, $icon, $href, $empty, $list])
                <article class="{{ $card }} flex flex-col p-4">
                    <div class="flex items-center gap-3">
                        <span @class(['flex size-9 shrink-0 items-center justify-center rounded-lg', 'bg-rose-50 text-rose-700 dark:bg-rose-400/10 dark:text-rose-300' => $total > 0, 'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400' => $total === 0])>
                            <x-ui.icon :name="$icon" class="size-4.5" />
                        </span>
                        <h3 class="min-w-0 flex-1 text-sm font-semibold text-gray-950 dark:text-white">{{ $title }}</h3>
                        <span class="text-xl font-bold tabular-nums text-gray-950 dark:text-white">{{ $number($total) }}</span>
                    </div>
                    @if ($total === 0)
                        <p class="mt-3 text-sm text-gray-500">{{ $empty }}</p>
                    @elseif ($list === 'tasks' && $can['tasks'])
                        <ul class="mt-3 divide-y divide-gray-100 text-sm dark:divide-white/10">
                            @foreach ($pending['tasks'] as $task)
                                <li class="py-1.5">
                                    <span class="block truncate font-medium text-gray-800 dark:text-gray-200">{{ $task['label'] }}</span>
                                    <span class="block truncate text-xs text-rose-600 dark:text-rose-400">{{ __('Prévue le :date', ['date' => $task['due']]) }}{{ $task['notice'] ? ' · '.$task['notice'] : '' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @elseif ($list === 'deadlines' && $can['notices'])
                        <ul class="mt-3 divide-y divide-gray-100 text-sm dark:divide-white/10">
                            @foreach ($pending['deadlines'] as $deadline)
                                <li class="py-1.5">
                                    <button type="button" class="w-full text-left" x-on:click="Livewire.dispatch('open-notice', { id: {{ $deadline['id'] }} })">
                                        <span class="block truncate font-medium text-gray-800 hover:underline dark:text-gray-200">{{ $deadline['object'] }}</span>
                                        <span class="block truncate text-xs text-gray-500">{{ $deadline['daysLeft'] === 0 ? __('Aujourd’hui') : __('J-:count', ['count' => $deadline['daysLeft']]) }} · {{ $deadline['deadline'] }}{{ $deadline['authority'] ? ' · '.$deadline['authority'] : '' }}</span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @elseif ($list === 'vault')
                        <ul class="mt-3 divide-y divide-gray-100 text-sm dark:divide-white/10">
                            @foreach ($pending['vault'] as $item)
                                <li class="py-1.5">
                                    <span class="block truncate font-medium text-gray-800 dark:text-gray-200">{{ $item['label'] }}</span>
                                    <span @class(['block text-xs', 'text-rose-600 dark:text-rose-400' => $item['expired'], 'text-amber-700 dark:text-amber-400' => ! $item['expired']])>{{ $item['expired'] ? __('Expirée le :date', ['date' => $item['expires']]) : __('Expire le :date', ['date' => $item['expires']]) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($href && $total > 0)
                        <a href="{{ $href }}" class="mt-auto pt-3 text-sm font-medium text-gray-600 hover:text-gray-950 dark:text-gray-300 dark:hover:text-white">{{ __('Ouvrir') }} <span aria-hidden="true">→</span></a>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
</div>

@php
    $number = static fn (int|float $value): string => number_format($value, 0, ',', ' ');
    $card = 'rounded-2xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10';
    $segmentButton = 'rounded-md px-2.5 py-1 text-xs font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600';
    $segmentOn = 'bg-white text-gray-950 shadow-sm dark:bg-gray-700 dark:text-white';
    $segmentOff = 'text-gray-600 hover:text-gray-950 dark:text-gray-400 dark:hover:text-white';
    $reviewLabel = match ($review['status'] ?? null) {
        'validee' => [__('Validée'), 'text-emerald-700 dark:text-emerald-400'],
        'proposee' => [__('À valider'), 'text-amber-700 dark:text-amber-400'],
        default => [__('À préparer'), 'text-gray-950 dark:text-white'],
    };
    $timelineTitle = match ($timeline['unit'] ?? 'day') {
        'week' => __('Avis publiés par semaine'),
        'month' => __('Avis publiés par mois'),
        'quarter' => __('Avis publiés par trimestre'),
        default => __('Avis publiés par jour'),
    };
@endphp

<div>
    <p class="text-sm font-medium text-gray-500 first-letter:uppercase">{{ $today->locale(app()->getLocale())->isoFormat('dddd D MMMM YYYY') }}</p>
    <x-ui.page-header class="mt-1" heading="{{ __('nav.home') }}">
        <x-slot:actions>
            @can('avis.lire')
                <x-ui.icon-button tooltip="{{ __('Ouvrir les avis') }}" href="{{ url('/avis') }}">
                    <x-ui.icon name="document" />
                </x-ui.icon-button>
            @endcan
            @can('relais.lire')
                <x-ui.icon-button tooltip="{{ __('Transmettre un avis') }}" href="{{ url('/relais') }}">
                    <x-ui.icon name="send" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        @if ($firstName)
            {{ __('Bonjour :name.', ['name' => $firstName]) }}
        @endif
        {{ __('Veille, réponse et suivi des marchés publics pour :company. Les avis du jour sont lus sur les sources publiques, puis préparés pour la revue de 5 h.', ['company' => $company->name]) }}
    </p>

    @if ($canNotices || $review)
        <section class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Indicateurs clés') }}">
            @if ($canNotices)
                <a href="{{ url('/avis') }}" class="{{ $card }} group flex items-start gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-2 focus-visible:outline-emerald-600">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
                        <x-ui.icon name="document" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Avis en base') }}</span>
                        <span class="mt-1 flex items-baseline gap-2">
                            <span class="text-3xl font-bold tracking-tight text-gray-950 tabular-nums dark:text-white">{{ $number($headline['notices']) }}</span>
                            @if ($headline['trend'] !== null)
                                <span @class([
                                    'rounded-full px-1.5 py-0.5 text-xs font-semibold tabular-nums',
                                    'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300' => $headline['trend'] > 0,
                                    'bg-rose-50 text-rose-700 dark:bg-rose-400/10 dark:text-rose-300' => $headline['trend'] < 0,
                                    'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-300' => $headline['trend'] === 0,
                                ]) title="{{ __('Par rapport aux 30 jours précédents') }}">{{ $headline['trend'] > 0 ? '+' : '' }}{{ $headline['trend'] }} %</span>
                            @endif
                        </span>
                        <span class="mt-1 block truncate text-xs text-gray-500">{{ __(':count publiés sur 30 jours', ['count' => $number($headline['recent'])]) }}</span>
                    </span>
                </a>

                <a href="{{ url('/avis') }}" class="{{ $card }} group flex items-start gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-2 focus-visible:outline-emerald-600">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300">
                        <x-ui.icon name="calendar" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Avis ouverts') }}</span>
                        <span class="mt-1 block text-3xl font-bold tracking-tight text-gray-950 tabular-nums dark:text-white">{{ $number($headline['open']) }}</span>
                        <span class="mt-1 block truncate text-xs text-gray-500">
                            @if ($headline['dueSoon'] > 0)
                                <span class="font-semibold text-rose-600 dark:text-rose-400">{{ $number($headline['dueSoon']) }}</span> {{ __('à remettre sous 7 jours') }}
                            @else
                                {{ __('Aucune remise sous 7 jours') }}
                            @endif
                        </span>
                    </span>
                </a>

                <a href="{{ url('/avis') }}" class="{{ $card }} group flex items-start gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-2 focus-visible:outline-emerald-600">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700 dark:bg-sky-400/10 dark:text-sky-300">
                        <x-ui.icon name="refresh" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Sources suivies') }}</span>
                        <span class="mt-1 flex items-baseline gap-2">
                            <span class="text-3xl font-bold tracking-tight text-gray-950 tabular-nums dark:text-white">{{ $number($headline['activeSources']) }}</span>
                            <span class="text-sm text-gray-500">/ {{ $number($headline['sources']) }}</span>
                            @if ($headline['failingSources'] > 0)
                                <span class="rounded-full bg-rose-50 px-1.5 py-0.5 text-xs font-semibold text-rose-700 dark:bg-rose-400/10 dark:text-rose-300">{{ __(':count en erreur', ['count' => $headline['failingSources']]) }}</span>
                            @endif
                        </span>
                        <span class="mt-1 block truncate text-xs text-gray-500">
                            {{ $headline['lastCollectedAt'] ? __('Dernière lecture le :date à :time', ['date' => $headline['lastCollectedAt']->format('d/m'), 'time' => $headline['lastCollectedAt']->format('H:i')]) : __('Aucune lecture lancée') }}
                        </span>
                    </span>
                </a>
            @endif

            @if ($review)
                <a href="{{ url('/revue') }}" class="{{ $card }} group flex items-start gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-2 focus-visible:outline-emerald-600">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700 dark:bg-violet-400/10 dark:text-violet-300">
                        <x-ui.icon name="bell" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Revue du jour') }}</span>
                        <span class="{{ $reviewLabel[1] }} mt-1 block text-3xl font-bold tracking-tight">{{ $reviewLabel[0] }}</span>
                        <span class="mt-1 block truncate text-xs text-gray-500">{{ __(':count rappel(s) aujourd’hui', ['count' => $review['reminders']]) }}</span>
                    </span>
                </a>
            @endif
        </section>
    @endif

    @if ($canNotices)
        <section class="mt-8" aria-labelledby="analyses-title">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="analyses-title" class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Analyse des avis') }}</h2>
                    <p class="text-sm text-gray-500">{{ __('Selon la date de publication écrite dans l’avis.') }}</p>
                </div>
                <div class="inline-flex rounded-lg bg-gray-100 p-0.5 dark:bg-white/5" role="group" aria-label="{{ __('Période analysée') }}">
                    @foreach ($periods as $key => $label)
                        <button type="button" wire:click="$set('period', '{{ $key }}')" aria-pressed="{{ $period === $key ? 'true' : 'false' }}" class="{{ $segmentButton }} {{ $period === $key ? $segmentOn : $segmentOff }}">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 grid gap-4 lg:grid-cols-3" wire:loading.class="opacity-60" wire:target="period, dimension, sort">
                <article class="{{ $card }} p-5 lg:col-span-2">
                    <header class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">{{ $timelineTitle }}</h3>
                            <p class="mt-0.5 text-xs text-gray-500">{{ $periods[$period] }}</p>
                        </div>
                        <p class="text-right">
                            <span class="block text-2xl font-bold tracking-tight text-gray-950 tabular-nums dark:text-white">{{ $number($timeline['total']) }}</span>
                            <span class="text-xs text-gray-500">{{ __('avis sur la période') }}</span>
                        </p>
                    </header>
                    @if ($timeline['total'] > 0)
                        <x-charts.columns class="mt-5" :buckets="$timeline['buckets']" :max="$timeline['max']" caption="{{ $timelineTitle }}, {{ $periods[$period] }}" />
                    @else
                        <x-ui.empty class="mt-5 rounded-xl bg-gray-50 text-center dark:bg-white/5">{{ __('Aucun avis publié sur cette période.') }}</x-ui.empty>
                    @endif
                </article>

                <article class="{{ $card }} p-5">
                    <h3 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Dates limites') }}</h3>
                    <p class="mt-0.5 text-xs text-gray-500">{{ __('Avis dont la date limite est écrite') }}</p>
                    <x-charts.donut class="mt-5" :segments="$deadlines['segments']" :total="$deadlines['total']" :center-label="__('avis datés')" />
                </article>

                <article class="{{ $card }} p-5 lg:col-span-2">
                    <header class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Répartition par :dimension', ['dimension' => \Illuminate\Support\Str::lcfirst($dimensions[$dimension])]) }}</h3>
                            <p class="mt-0.5 text-xs text-gray-500">
                                {{ __(':count valeur(s)', ['count' => $number($breakdown['distinct'])]) }} · {{ $periods[$period] }}
                                @if ($dimension === 'source')
                                    · {{ __('un avis repris par plusieurs sources compte pour chacune') }}
                                @endif
                                @if ($breakdown['missing'] > 0)
                                    · {{ __(':count avis sans acheteur écrit', ['count' => $number($breakdown['missing'])]) }}
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <label class="sr-only" for="home-dimension">{{ __('Répartir par') }}</label>
                            <div class="w-40">
                                <select id="home-dimension" class="js-select2 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 dark:bg-gray-950 dark:text-white dark:ring-white/15" data-select2-search="false" wire:model.live="dimension">
                                    @foreach ($dimensions as $key => $label)
                                        <option value="{{ $key }}" @selected($dimension === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="inline-flex rounded-lg bg-gray-100 p-0.5 dark:bg-white/5" role="group" aria-label="{{ __('Trier') }}">
                                @foreach ($sorts as $key => $label)
                                    <button type="button" wire:click="$set('sort', '{{ $key }}')" aria-pressed="{{ $sort === $key ? 'true' : 'false' }}" class="{{ $segmentButton }} {{ $sort === $key ? $segmentOn : $segmentOff }}">{{ $label }}</button>
                                @endforeach
                            </div>
                        </div>
                    </header>
                    @if ($breakdown['rows'] !== [])
                        <x-charts.bars class="mt-5" :rows="$breakdown['rows']" />
                    @else
                        <x-ui.empty class="mt-5 rounded-xl bg-gray-50 text-center dark:bg-white/5">{{ __('Rien à répartir sur cette période.') }}</x-ui.empty>
                    @endif
                </article>

                <article class="{{ $card }} flex flex-col p-5">
                    <h3 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Prochaines échéances') }}</h3>
                    <p class="mt-0.5 text-xs text-gray-500">{{ __('Date limite la plus proche en premier') }}</p>
                    @forelse ($upcoming as $item)
                        @if ($loop->first)
                            <ul class="-mx-2 mt-3 divide-y divide-gray-100 dark:divide-white/5" role="list">
                        @endif
                        <li>
                            <button type="button" class="flex w-full items-start gap-3 rounded-lg px-2 py-2.5 text-left hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-emerald-600 dark:hover:bg-white/5" x-on:click="Livewire.dispatch('open-notice', { id: {{ $item['id'] }} })">
                                <span @class([
                                    'flex w-12 shrink-0 flex-col items-center rounded-lg py-1 text-center leading-tight',
                                    'bg-rose-50 text-rose-700 dark:bg-rose-400/10 dark:text-rose-300' => $item['daysLeft'] <= 7,
                                    'bg-amber-50 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300' => $item['daysLeft'] > 7 && $item['daysLeft'] <= 30,
                                    'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300' => $item['daysLeft'] > 30,
                                ])>
                                    @if ($item['daysLeft'] === 0)
                                        <span class="py-1 text-xs font-bold uppercase">{{ __('Auj.') }}</span>
                                    @else
                                        <span class="text-base font-bold tabular-nums">{{ $item['daysLeft'] }}</span>
                                        <span class="text-[0.625rem] uppercase">{{ $item['daysLeft'] === 1 ? __('jour') : __('jours') }}</span>
                                    @endif
                                </span>
                                <span class="min-w-0">
                                    <span class="line-clamp-2 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $item['object'] }}</span>
                                    <span class="mt-0.5 block truncate text-xs text-gray-500">{{ $item['deadline'] }}{{ $item['authority'] ? ' · '.$item['authority'] : '' }}</span>
                                </span>
                            </button>
                        </li>
                        @if ($loop->last)
                            </ul>
                        @endif
                    @empty
                        <x-ui.empty class="mt-4 rounded-xl bg-gray-50 text-center dark:bg-white/5">{{ __('Aucune date limite à venir.') }}</x-ui.empty>
                    @endforelse
                    <a href="{{ url('/avis') }}" class="mt-auto inline-flex items-center gap-1 pt-3 text-sm font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-400">
                        {{ __('Tous les avis') }} <x-ui.icon name="arrow-right" class="size-4" />
                    </a>
                </article>
            </div>
        </section>
    @endif

    @if ($pipeline)
        @php
            $steps = collect($stages)->map(fn (array $stage, string $key) => $stage + ['value' => $pipeline[$key]])->values();
            $reference = max(1, $steps->max('value'));
        @endphp
        <section class="mt-8" aria-labelledby="pipeline-title">
            <h2 id="pipeline-title" class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Du repérage au marché') }}</h2>
            <p class="text-sm text-gray-500">{{ __('Parcours des avis pour :company, depuis le début.', ['company' => $company->name]) }}</p>
            <ol class="mt-4 grid gap-3 sm:grid-cols-2 {{ [2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-4'][$steps->count()] ?? 'lg:grid-cols-5' }}" role="list">
                @foreach ($steps as $step)
                    @php $previous = $loop->first ? null : $steps[$loop->index - 1]['value']; @endphp
                    <li>
                        <a href="{{ $step['href'] }}" class="{{ $card }} block h-full p-4 transition hover:shadow-md focus-visible:outline-2 focus-visible:outline-emerald-600">
                            <span class="block text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $loop->iteration }}. {{ $step['label'] }}</span>
                            <span class="mt-2 flex items-baseline justify-between gap-2">
                                <span class="text-2xl font-bold tracking-tight text-gray-950 tabular-nums dark:text-white">{{ $number($step['value']) }}</span>
                                @if ($previous !== null && $previous > 0)
                                    <span class="rounded-full bg-gray-100 px-1.5 py-0.5 text-xs font-medium tabular-nums text-gray-600 dark:bg-white/5 dark:text-gray-300" title="{{ __('Part de l’étape précédente') }}">{{ number_format($step['value'] / $previous * 100, 0, ',', ' ') }} %</span>
                                @endif
                            </span>
                            <span class="mt-3 block h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5">
                                <span class="block h-full rounded-full bg-[#143028] dark:bg-emerald-400" style="width: {{ $step['value'] > 0 ? max(2, round($step['value'] / $reference * 100, 2)) : 0 }}%"></span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @php
        $shortcuts = array_values(array_filter([
            Gate::allows('avis.lire') ? [__('Collecte'), __('Lectures à 3 h, 8 h, 12 h et 16 h, heure de Ouagadougou. L’édition du ministère fait foi.'), __('Voir les sources'), url('/avis'), 'refresh', 'bg-sky-50 text-sky-700 dark:bg-sky-400/10 dark:text-sky-300'] : null,
            Gate::allows('relais.lire') ? [__('Relais régional'), __('Un avis affiché seulement sur place se photographie ici, même sans réseau.'), __('Transmettre un avis'), url('/relais'), 'send', 'bg-teal-50 text-teal-700 dark:bg-teal-400/10 dark:text-teal-300'] : null,
            Gate::allows('qualification.lire') ? [__('Qualification'), (isset($pipeline['qualified']) ? __(':count avis reprennent un mot du profil ou ont été retenus.', ['count' => $pipeline['qualified']]).' ' : __('Les avis sont notés selon le profil.').' ').__('Un responsable valide la note.'), __('Ouvrir la qualification'), url('/qualification'), 'check', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300'] : null,
            Gate::allows('intelligence.lire') ? [__('Atelier IA'), __('L’IA propose un verdict motivé pour chaque avis ouvert. Vous acceptez ou rejetez.'), __('Voir les propositions'), url('/intelligence'), 'spark', 'bg-violet-50 text-violet-700 dark:bg-violet-400/10 dark:text-violet-300'] : null,
            Gate::allows('revue.lire') ? [__('Revue du jour'), __('Les avis retenus sont proposés chaque matin avant 5 h, puis validés.'), __('Ouvrir la revue'), url('/revue'), 'calendar', 'bg-amber-50 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300'] : null,
        ]));
    @endphp
    @if ($shortcuts !== [])
        <section class="mt-8" aria-labelledby="shortcuts-title">
            <h2 id="shortcuts-title" class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Accès rapides') }}</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 {{ [1 => 'xl:grid-cols-1', 2 => 'xl:grid-cols-2', 3 => 'xl:grid-cols-3', 4 => 'xl:grid-cols-4'][count($shortcuts)] ?? 'xl:grid-cols-5' }}">
                @foreach ($shortcuts as [$title, $text, $cta, $href, $icon, $tone])
                    <a href="{{ $href }}" class="{{ $card }} group flex flex-col p-4 transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-2 focus-visible:outline-emerald-600">
                        <span class="flex items-center gap-3">
                            <span class="{{ $tone }} flex size-9 shrink-0 items-center justify-center rounded-lg">
                                <x-ui.icon :name="$icon" class="size-4.5" />
                            </span>
                            <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ $title }}</span>
                        </span>
                        <span class="mt-3 block flex-1 text-sm leading-6 text-gray-600 dark:text-gray-400">{{ $text }}</span>
                        <span class="mt-3 inline-flex items-center gap-1 text-sm font-medium text-emerald-700 group-hover:gap-2 dark:text-emerald-400">
                            {{ $cta }} <x-ui.icon name="arrow-right" class="size-4 transition-all" />
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>

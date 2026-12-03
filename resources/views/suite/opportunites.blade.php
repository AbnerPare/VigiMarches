@php
    $tones = [
        'amber' => ['badge' => 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-400/10 dark:text-amber-300 dark:ring-amber-400/20', 'bar' => 'bg-amber-500', 'icon' => 'bg-amber-50 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300'],
        'emerald' => ['badge' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20 dark:bg-emerald-400/10 dark:text-emerald-300 dark:ring-emerald-400/20', 'bar' => 'bg-emerald-500', 'icon' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300'],
        'sky' => ['badge' => 'bg-sky-50 text-sky-800 ring-sky-600/20 dark:bg-sky-400/10 dark:text-sky-300 dark:ring-sky-400/20', 'bar' => 'bg-sky-500', 'icon' => 'bg-sky-50 text-sky-700 dark:bg-sky-400/10 dark:text-sky-300'],
        'violet' => ['badge' => 'bg-violet-50 text-violet-800 ring-violet-600/20 dark:bg-violet-400/10 dark:text-violet-300 dark:ring-violet-400/20', 'bar' => 'bg-violet-500', 'icon' => 'bg-violet-50 text-violet-700 dark:bg-violet-400/10 dark:text-violet-300'],
        'rose' => ['badge' => 'bg-rose-50 text-rose-800 ring-rose-600/20 dark:bg-rose-400/10 dark:text-rose-300 dark:ring-rose-400/20', 'bar' => 'bg-rose-500', 'icon' => 'bg-rose-50 text-rose-700 dark:bg-rose-400/10 dark:text-rose-300'],
        'indigo' => ['badge' => 'bg-indigo-50 text-indigo-800 ring-indigo-600/20 dark:bg-indigo-400/10 dark:text-indigo-300 dark:ring-indigo-400/20', 'bar' => 'bg-indigo-500', 'icon' => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-400/10 dark:text-indigo-300'],
        'gray' => ['badge' => 'bg-gray-50 text-gray-700 ring-gray-600/20 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10', 'bar' => 'bg-gray-500', 'icon' => 'bg-gray-100 text-gray-700 dark:bg-white/5 dark:text-gray-300'],
    ];

    $sections = [
        'thin' => ['label' => 'Faible concurrence', 'tone' => 'amber', 'icon' => 'thumb-up', 'when' => 'Date', 'intro' => 'Un seul soumissionnaire enregistré, un résultat infructueux ou une relance écrite, sur six mois.', 'items' => $report['thin'], 'empty' => $report['empty_thin']],
        'open' => ['label' => 'Candidater maintenant', 'tone' => 'emerald', 'icon' => 'calendar', 'when' => 'Date limite', 'intro' => 'Avis dont la date limite écrite n’est pas passée et qui reprennent une ligne du profil.', 'items' => $report['open'], 'empty' => $report['empty_open']],
        ...($close === null ? [] : [
            'close' => ['label' => 'Proches du métier', 'tone' => 'indigo', 'icon' => 'spark', 'when' => 'Date limite', 'intro' => 'Avis ouverts rapprochés du profil par le sens du texte, même sans mot du profil en commun.', 'items' => $close, 'empty' => 'Aucun avis ouvert assez proche du profil.'],
        ]),
        'upcoming' => ['label' => 'Marchés à venir', 'tone' => 'sky', 'icon' => 'document', 'when' => 'Date', 'intro' => 'Plans de passation des douze derniers mois, et acheteurs vus au moins deux fois sur six mois.', 'items' => $report['upcoming'], 'empty' => $report['empty_upcoming']],
        'axes' => ['label' => 'Axes de développement', 'tone' => 'violet', 'icon' => 'spark', 'when' => 'Date', 'intro' => 'Ce que les marchés peu concurrentiels demandent et que le profil ne couvre pas encore.', 'items' => $report['axes'], 'empty' => $report['empty_axes']],
        'constraints' => ['label' => 'Contraintes de paiement', 'tone' => 'rose', 'icon' => 'bell', 'when' => 'Date', 'intro' => 'Retards de paiement enregistrés pour '.$company->name.'.', 'items' => $report['constraints'], 'empty' => $report['empty_constraints']],
    ];

    $indicatorGroups = ['buyers' => 'Par acheteur', 'domains' => 'Par domaine', 'regions' => 'Par territoire'];
    $indicatorCount = count($report['buyers']) + count($report['domains']) + count($report['regions']);

    $facts = static function (array $item, string $whenLabel): array {
        return array_values(array_filter([
            ['Autorité contractante', $item['authority'] ?? null],
            [$whenLabel, $item['when'] ?? null],
            ['Montant', $item['amount'] ?? null],
            ['Soumissionnaires enregistrés', isset($item['candidates']) ? (string) $item['candidates'] : null],
            ['Attributaire', $item['winner'] ?? null],
            ['Territoire', $item['region'] ?? null],
            ['Domaine', $item['domain'] ?? null],
            ['Marchés sur six mois', isset($item['markets']) ? (string) $item['markets'] : null],
        ], static fn (array $fact): bool => is_string($fact[1]) && $fact[1] !== ''));
    };

    $canOpenNotice = auth()->user()?->can('avis.lire') ?? false;
@endphp

<x-layouts.app :title="__('nav.opportunites')" wide>
    <x-ui.page-header heading="{{ __('nav.opportunites') }}" :badge="$company->name">
        <x-slot:actions>
            <x-ui.icon-button tooltip="Télécharger le rapport trimestriel" href="{{ url('/opportunites/rapport') }}">
                <x-ui.icon name="download" />
            </x-ui.icon-button>
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        Période du {{ $report['period'] }}. Le nombre de soumissionnaires est celui des participations enregistrées : un avis sans participation n’a pas de nombre de candidats.
        Les résultats et les retards de paiement sont ceux de {{ $company->name }}.
    </p>

    <section class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5" aria-label="Indicateurs de la période">
        @foreach ([
            ['Marchés observés', $report['markets_label'], 'Sur six mois', 'document'],
            ['Candidats en moyenne', $report['average_label'], 'Participations enregistrées', 'users'],
            ['Part infructueuse', $report['fruitless_label'], 'Résultats sans attributaire', 'x'],
            ['Candidat unique', $report['single_label'], 'Un seul soumissionnaire', 'thumb-up'],
            ['Part relancée', $report['relaunched_label'], 'Relances écrites', 'refresh'],
        ] as [$label, $value, $hint, $icon])
            <div @class(['flex items-start gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10', 'col-span-2 sm:col-span-1' => $loop->first])>
                <span class="hidden size-10 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-700 2xl:flex dark:bg-white/5 dark:text-gray-300">
                    <x-ui.icon :name="$icon" class="size-5" />
                </span>
                <div class="min-w-0">
                    <p class="truncate text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $label }}</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-gray-950 dark:text-white">{{ $value }}</p>
                    <p class="mt-0.5 truncate text-xs text-gray-500">{{ $hint }}</p>
                </div>
            </div>
        @endforeach
    </section>

    <div class="mt-4 flex items-start gap-3 rounded-2xl bg-gradient-to-r from-gray-900 to-gray-700 p-4 text-sm text-white shadow-sm dark:from-white/10 dark:to-white/5">
        <x-ui.icon name="building-office" class="mt-0.5 size-5 shrink-0 text-white/70" />
        <p><span class="font-semibold">Concentration.</span> {{ $report['concentration'] }}</p>
    </div>

    <div
        class="mt-8"
        x-data="{
            tab: 'thin',
            indicator: 'buyers',
            q: '',
            detail: null,
            show(item) { this.detail = item },
            close() { this.detail = null },
            openNotice(id) {
                this.close()
                Livewire.dispatch('open-notice', { id })
            },
            matches(text) { return ! this.q || text.includes(this.q.toLowerCase()) },
        }"
        x-on:keydown.escape.window="if (detail) close()"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex max-w-full flex-wrap gap-1 rounded-xl bg-white p-1 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" role="tablist" aria-label="Sections">
                @foreach ($sections as $key => $section)
                    <button
                        type="button"
                        role="tab"
                        class="inline-flex shrink-0 items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium transition"
                        x-on:click="tab = '{{ $key }}'"
                        :class="tab === '{{ $key }}' ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5'"
                        :aria-selected="tab === '{{ $key }}'"
                    >
                        {{ $section['label'] }}
                        <span class="rounded-full px-1.5 text-xs" :class="tab === '{{ $key }}' ? 'bg-white/20' : 'bg-gray-100 dark:bg-white/10'">{{ count($section['items']) }}</span>
                    </button>
                @endforeach
                <button
                    type="button"
                    role="tab"
                    class="inline-flex shrink-0 items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium transition"
                    x-on:click="tab = 'indicators'"
                    :class="tab === 'indicators' ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5'"
                    :aria-selected="tab === 'indicators'"
                >
                    Indicateurs
                    <span class="rounded-full px-1.5 text-xs" :class="tab === 'indicators' ? 'bg-white/20' : 'bg-gray-100 dark:bg-white/10'">{{ $indicatorCount }}</span>
                </button>
            </div>

            <label class="relative w-full sm:w-72">
                <span class="sr-only">Chercher dans les cartes</span>
                <x-ui.icon name="magnifying-glass" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-gray-400" />
                <input type="search" x-model.debounce.200ms="q" placeholder="Chercher dans les cartes" class="h-9 w-full rounded-lg border-0 bg-white pl-9 pr-3 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-gray-900 dark:bg-gray-900 dark:text-white dark:ring-white/15">
            </label>
        </div>

        @foreach ($sections as $key => $section)
            @php $tone = $tones[$section['tone']]; @endphp
            <section class="mt-5" role="tabpanel" x-show="tab === '{{ $key }}'" @unless ($loop->first) x-cloak @endunless>
                <div class="flex items-center gap-3">
                    <span class="flex size-9 items-center justify-center rounded-xl {{ $tone['icon'] }}">
                        <x-ui.icon :name="$section['icon']" class="size-5" />
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $section['label'] }}</h2>
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $section['intro'] }}</p>
                    </div>
                </div>

                @if ($section['items'] === [])
                    <div class="mt-4 rounded-2xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500 dark:border-white/15">
                        {{ $section['empty'] }}
                    </div>
                @else
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($section['items'] as $item)
                            @php
                                $search = mb_strtolower(implode(' ', array_filter([$item['title'], $item['authority'] ?? null, $item['basis'], $item['region'] ?? null, $item['domain'] ?? null])));
                                $payload = [
                                    'section' => $section['label'],
                                    'tone' => $tone['badge'],
                                    'title' => $item['title'],
                                    'basis' => $item['basis'],
                                    'flags' => $item['flags'] ?? [],
                                    'facts' => $facts($item, $section['when']),
                                    'competitors' => $item['competitors'] ?? [],
                                    'found' => $item['found'] ?? [],
                                    'notice_id' => $canOpenNotice ? ($item['notice_id'] ?? null) : null,
                                ];
                            @endphp
                            <button
                                type="button"
                                class="group relative flex h-full flex-col overflow-hidden rounded-2xl bg-white p-5 text-left shadow-sm ring-1 ring-gray-950/5 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-gray-950/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-white/20"
                                aria-haspopup="dialog"
                                x-show="matches(@js($search))"
                                x-on:click="show(@js($payload))"
                            >
                                <span class="absolute inset-x-0 top-0 h-1 {{ $tone['bar'] }}" aria-hidden="true"></span>
                                <span class="flex flex-wrap items-center gap-1.5">
                                    @forelse ($item['flags'] ?? [] as $flag)
                                        <span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $tone['badge'] }}">{{ $flag }}</span>
                                    @empty
                                        <span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $tone['badge'] }}">{{ $section['label'] }}</span>
                                    @endforelse
                                    @isset($item['days_left'])
                                        <span class="ml-auto rounded-full bg-gray-900 px-2 py-0.5 text-xs font-semibold text-white dark:bg-white dark:text-gray-900">J-{{ $item['days_left'] }}</span>
                                    @endisset
                                </span>
                                <span class="mt-3 line-clamp-3 font-semibold leading-6 text-gray-950 dark:text-white">{{ $item['title'] }}</span>
                                @if (! empty($item['authority']))
                                    <span class="mt-2 flex items-center gap-1.5 text-sm text-gray-500">
                                        <x-ui.icon name="building-office" class="size-4 shrink-0" />
                                        <span class="truncate">{{ $item['authority'] }}</span>
                                    </span>
                                @endif
                                <span class="mt-3 line-clamp-3 text-sm text-gray-600 dark:text-gray-300">{{ $item['basis'] }}</span>
                                @if (! empty($item['when']) || ! empty($item['amount']))
                                    <span class="mt-auto flex items-center justify-between gap-3 border-t border-gray-100 pt-3 text-xs text-gray-500 dark:border-white/10">
                                        <span class="flex items-center gap-1.5">
                                            @if (! empty($item['when']))
                                                <x-ui.icon name="calendar" class="size-4" /> {{ $item['when'] }}
                                            @endif
                                        </span>
                                        @if (! empty($item['amount']))
                                            <span class="font-medium text-gray-700 dark:text-gray-200">{{ $item['amount'] }}</span>
                                        @endif
                                    </span>
                                @endif
                                <span class="mt-3 flex items-center gap-1 text-xs font-medium text-gray-400 transition group-hover:text-gray-900 dark:group-hover:text-white">
                                    Voir le détail <x-ui.icon name="chevron-right" class="size-3.5" />
                                </span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach

        <section class="mt-5" role="tabpanel" x-show="tab === 'indicators'" x-cloak>
            @if ($indicatorCount === 0)
                <div class="rounded-2xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500 dark:border-white/15">
                    {{ $report['empty_indicators'] }}
                </div>
            @else
                <div class="inline-flex rounded-lg bg-gray-100 p-1 dark:bg-white/5" role="group" aria-label="Regrouper par">
                    @foreach ($indicatorGroups as $key => $heading)
                        <button
                            type="button"
                            class="rounded-md px-3 py-1 text-sm font-medium transition"
                            x-on:click="indicator = '{{ $key }}'"
                            :class="indicator === '{{ $key }}' ? 'bg-white text-gray-950 shadow-sm dark:bg-gray-900 dark:text-white' : 'text-gray-600 dark:text-gray-300'"
                            :aria-pressed="indicator === '{{ $key }}'"
                        >{{ $heading }}</button>
                    @endforeach
                </div>

                @foreach ($indicatorGroups as $key => $heading)
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" x-show="indicator === '{{ $key }}'" @unless ($loop->first) x-cloak @endunless>
                        @foreach ($report[$key] as $row)
                            @php
                                $payload = [
                                    'section' => $heading,
                                    'tone' => $tones['gray']['badge'],
                                    'title' => $row['label'],
                                    'basis' => $row['markets'].' marché(s) observé(s) sur la période.',
                                    'flags' => [],
                                    'facts' => [
                                        ['Marchés', $row['markets']],
                                        ['Candidats en moyenne', $row['candidates']],
                                        ['Infructueux', $row['fruitless']],
                                        ['Candidat unique', $row['single']],
                                        ['Relancés', $row['relaunched']],
                                        ['Montant cumulé', $row['amount']],
                                    ],
                                    'competitors' => [],
                                    'found' => [],
                                    'notice_id' => null,
                                ];
                            @endphp
                            <button
                                type="button"
                                class="flex h-full flex-col rounded-2xl bg-white p-5 text-left shadow-sm ring-1 ring-gray-950/5 transition hover:-translate-y-0.5 hover:shadow-md dark:bg-gray-900 dark:ring-white/10"
                                aria-haspopup="dialog"
                                x-show="matches(@js(mb_strtolower($row['label'])))"
                                x-on:click="show(@js($payload))"
                            >
                                <span class="line-clamp-2 font-semibold text-gray-950 dark:text-white">{{ $row['label'] }}</span>
                                <span class="mt-2 text-3xl font-bold tracking-tight text-gray-950 dark:text-white">{{ $row['markets'] }} <span class="text-sm font-medium text-gray-500">marché(s)</span></span>
                                <span class="mt-4 grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                                    <span><span class="block text-gray-500">Candidats</span><span class="font-medium text-gray-900 dark:text-gray-100">{{ $row['candidates'] }}</span></span>
                                    <span><span class="block text-gray-500">Infructueux</span><span class="font-medium text-gray-900 dark:text-gray-100">{{ $row['fruitless'] }}</span></span>
                                    <span><span class="block text-gray-500">Candidat unique</span><span class="font-medium text-gray-900 dark:text-gray-100">{{ $row['single'] }}</span></span>
                                    <span><span class="block text-gray-500">Relancés</span><span class="font-medium text-gray-900 dark:text-gray-100">{{ $row['relaunched'] }}</span></span>
                                </span>
                                <span class="mt-auto border-t border-gray-100 pt-3 text-xs font-medium text-gray-700 dark:border-white/10 dark:text-gray-200">{{ $row['amount'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @endforeach
            @endif
        </section>

        <template x-teleport="body">
            <div class="fixed inset-0 z-[60]" x-show="detail" x-cloak role="dialog" aria-modal="true" aria-labelledby="opportunity-detail-title">
                <div class="absolute inset-0 bg-gray-950/40 backdrop-blur-[1px]" x-show="detail" x-transition.opacity x-on:click="close()"></div>
                <aside
                    class="absolute inset-y-0 right-0 flex w-full max-w-lg flex-col bg-white shadow-2xl dark:bg-gray-900"
                    x-show="detail"
                    x-transition:enter="transition duration-200 ease-out"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition duration-150 ease-in"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="translate-x-full"
                    x-trap.noscroll="detail"
                >
                    <template x-if="detail">
                        <div class="flex h-full flex-col">
                            <header class="flex items-start gap-3 border-b border-gray-100 p-5 dark:border-white/10">
                                <div class="min-w-0 flex-1">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset" :class="detail.tone" x-text="detail.section"></span>
                                    <h2 id="opportunity-detail-title" class="mt-2 text-lg font-semibold leading-7 text-gray-950 dark:text-white" x-text="detail.title"></h2>
                                </div>
                                <button type="button" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-white/5" x-on:click="close()">
                                    <span class="sr-only">Fermer</span>
                                    <x-ui.icon name="x" class="size-5" />
                                </button>
                            </header>

                            <div class="flex-1 space-y-6 overflow-y-auto p-5 text-sm">
                                <div class="flex flex-wrap gap-1.5" x-show="detail.flags.length">
                                    <template x-for="flag in detail.flags" :key="flag">
                                        <span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset" :class="detail.tone" x-text="flag"></span>
                                    </template>
                                </div>

                                <section>
                                    <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pourquoi</h3>
                                    <p class="mt-1.5 leading-6 text-gray-700 dark:text-gray-200" x-text="detail.basis"></p>
                                </section>

                                <section x-show="detail.facts.length">
                                    <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Fiche</h3>
                                    <dl class="mt-2 divide-y divide-gray-100 rounded-xl ring-1 ring-gray-950/5 dark:divide-white/10 dark:ring-white/10">
                                        <template x-for="fact in detail.facts" :key="fact[0]">
                                            <div class="flex items-start justify-between gap-4 px-3 py-2.5">
                                                <dt class="text-gray-500" x-text="fact[0]"></dt>
                                                <dd class="text-right font-medium text-gray-950 dark:text-white" x-text="fact[1]"></dd>
                                            </div>
                                        </template>
                                    </dl>
                                </section>

                                <section x-show="detail.found.length">
                                    <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Lignes du profil retrouvées</h3>
                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                        <template x-for="line in detail.found" :key="line">
                                            <span class="rounded-md bg-gray-100 px-2 py-1 text-xs text-gray-700 dark:bg-white/5 dark:text-gray-200" x-text="line"></span>
                                        </template>
                                    </div>
                                </section>

                                <section x-show="detail.competitors.length">
                                    <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Soumissionnaires enregistrés</h3>
                                    <ul class="mt-2 space-y-1">
                                        <template x-for="name in detail.competitors" :key="name">
                                            <li class="flex items-center gap-2 text-gray-700 dark:text-gray-200">
                                                <x-ui.icon name="users" class="size-4 text-gray-400" />
                                                <span x-text="name"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </section>
                            </div>

                            <footer class="flex justify-end gap-2 border-t border-gray-100 p-4 dark:border-white/10">
                                <button type="button" class="rounded-lg px-3 py-2 text-sm font-medium text-gray-700 ring-1 ring-gray-950/10 hover:bg-gray-50 dark:text-gray-200 dark:ring-white/15 dark:hover:bg-white/5" x-on:click="close()">Fermer</button>
                                <button type="button" class="inline-flex items-center gap-1.5 rounded-lg bg-gray-900 px-3 py-2 text-sm font-medium text-white hover:bg-gray-800 dark:bg-white dark:text-gray-900" x-show="detail.notice_id" x-on:click="openNotice(detail.notice_id)">
                                    <x-ui.icon name="document" class="size-4" /> Ouvrir l’avis
                                </button>
                            </footer>
                        </div>
                    </template>
                </aside>
            </div>
        </template>
    </div>
</x-layouts.app>

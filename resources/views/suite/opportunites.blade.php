<x-layouts.app :title="__('nav.opportunites')" wide>
    <x-ui.page-header heading="{{ __('nav.opportunites') }}" :badge="$company->name">
        <x-slot:actions>
            <x-ui.icon-button tooltip="Télécharger le rapport trimestriel" href="{{ url('/opportunites/rapport') }}">
                <x-ui.icon name="download" />
            </x-ui.icon-button>
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mt-3 max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        Indicateurs du {{ $report['period'] }}. Le nombre de soumissionnaires est celui des participations enregistrées : un avis sans participation n’a pas de nombre de candidats.
        Un marché est retenu s’il a un seul soumissionnaire enregistré, un résultat infructueux ou une relance écrite.
        Les résultats et les retards de paiement sont ceux de {{ $company->name }}.
    </p>

    <section class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.stat label="Marchés observés" :value="$report['markets_label']" />
        <x-ui.stat label="Candidats en moyenne" :value="$report['average_label']" />
        <x-ui.stat label="Part infructueuse" :value="$report['fruitless_label']" />
        <x-ui.stat label="Candidat unique" :value="$report['single_label']" />
        <x-ui.stat label="Part relancée" :value="$report['relaunched_label']" />
    </section>
    <p class="mt-4 text-sm text-gray-700 dark:text-gray-200">{{ $report['concentration'] }}</p>

    @include('suite.partials.opportunity-list', ['heading' => 'Faible concurrence', 'items' => $report['thin'], 'empty' => $report['empty_thin'], 'meta' => true])
    @include('suite.partials.opportunity-list', ['heading' => 'Candidater maintenant', 'intro' => 'Avis dont la date limite écrite n’est pas passée et qui reprennent une ligne du profil.', 'items' => $report['open'], 'empty' => $report['empty_open'], 'meta' => true])
    @include('suite.partials.opportunity-list', ['heading' => 'Marchés à venir', 'intro' => 'Plans de passation des douze derniers mois, et acheteurs vus au moins deux fois sur six mois.', 'items' => $report['upcoming'], 'empty' => $report['empty_upcoming'], 'meta' => false])
    @include('suite.partials.opportunity-list', ['heading' => 'Axes de développement', 'items' => $report['axes'], 'empty' => $report['empty_axes'], 'meta' => false])

    <section class="mt-10">
        <h2 class="text-lg font-semibold text-gray-950 dark:text-white">Indicateurs</h2>
        @if ($report['buyers'] === [] && $report['domains'] === [] && $report['regions'] === [])
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">{{ $report['empty_indicators'] }}</p>
        @else
            @foreach (['buyers' => 'Par acheteur', 'domains' => 'Par domaine', 'regions' => 'Par territoire'] as $key => $heading)
                <h3 class="mt-6 text-sm font-semibold text-gray-950 dark:text-white">{{ $heading }}</h3>
                <div class="mt-3 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-3 py-3">Libellé</th>
                                <th class="px-3 py-3">Marchés</th>
                                <th class="px-3 py-3">Candidats</th>
                                <th class="px-3 py-3">Infructueux</th>
                                <th class="px-3 py-3">Candidat unique</th>
                                <th class="px-3 py-3">Relancés</th>
                                <th class="px-3 py-3">Montant</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                            @foreach ($report[$key] as $row)
                                <tr>
                                    <td class="px-3 py-3 font-medium text-gray-950 dark:text-white">{{ $row['label'] }}</td>
                                    <td class="px-3 py-3 text-gray-700 dark:text-gray-200">{{ $row['markets'] }}</td>
                                    <td class="px-3 py-3 text-gray-700 dark:text-gray-200">{{ $row['candidates'] }}</td>
                                    <td class="px-3 py-3 text-gray-700 dark:text-gray-200">{{ $row['fruitless'] }}</td>
                                    <td class="px-3 py-3 text-gray-700 dark:text-gray-200">{{ $row['single'] }}</td>
                                    <td class="px-3 py-3 text-gray-700 dark:text-gray-200">{{ $row['relaunched'] }}</td>
                                    <td class="px-3 py-3 text-gray-700 dark:text-gray-200">{{ $row['amount'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        @endif
    </section>

    @include('suite.partials.opportunity-list', ['heading' => 'Contraintes de paiement', 'items' => $report['constraints'], 'empty' => $report['empty_constraints'], 'meta' => false])
</x-layouts.app>

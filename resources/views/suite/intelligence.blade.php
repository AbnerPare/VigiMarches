<x-layouts.app title="{{ __('nav.intelligence') }}">
    <div x-data="{ lane: 'flash' }">
    <x-ui.page-header heading="{{ __('screens.hybrid') }}">
        <x-slot:actions>
            <x-ui.icon-button tooltip="Volume" x-on:click="lane = 'flash'" x-bind:class="lane === 'flash' ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900' : ''">
                <x-ui.icon name="bars" />
            </x-ui.icon-button>
            <x-ui.icon-button tooltip="Rédaction" x-on:click="lane = 'haiku'" x-bind:class="lane === 'haiku' ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900' : ''">
                <x-ui.icon name="pencil" />
            </x-ui.icon-button>
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">
        Gemini Flash, sur son palier gratuit, relit le volume des avis déjà publics.
        Claude Haiku rédige les textes courts : la revue, une réponse, une règle.
        Une personne valide. Le coffre, les CV et les prix restent dans l’application.
    </p>

    <section class="mt-8 grid gap-4 sm:grid-cols-3">
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-zinc-500">Plafond du mois</p>
            <p class="mt-2 text-3xl font-semibold tracking-tight">{{ $projection['monthly_usd'] }} $</p>
        </article>
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-zinc-500">Plafond de l’année</p>
            <p class="mt-2 text-3xl font-semibold tracking-tight">{{ $projection['annual_usd'] }} $</p>
            <p class="mt-2 text-sm text-zinc-600">40 $ × 12</p>
        </article>
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-zinc-500">Simulation de l’année</p>
            <p class="mt-2 text-3xl font-semibold tracking-tight">{{ number_format($projection['year_millionths'] / 1000000, 6, ',', ' ') }} $</p>
            <p class="mt-2 text-sm text-zinc-600">Sous le plafond de {{ $projection['annual_usd'] }} $.</p>
        </article>
    </section>

        <section class="mt-8 grid gap-4 lg:grid-cols-2">
        <article class="rounded-2xl border bg-white p-5 shadow-sm" x-bind:class="lane === 'flash' ? 'border-[#143028]' : 'border-zinc-200'">
            <h2 class="text-base font-semibold">Gemini Flash — volume</h2>
            <p class="mt-2 text-sm leading-6 text-zinc-600">
                Modèle {{ $projection['flash_model'] }}. Qualification, extraction et classement des avis publics.
                {{ $projection['notices'] }} avis déjà en base. Coût simulé : {{ number_format($projection['flash_millionths'] / 1000000, 2, ',', ' ') }} $.
                Le palier gratuit peut servir à améliorer les produits de Google : seul le texte déjà public est concerné.
            </p>
            <p class="mt-3 text-sm text-zinc-600">{{ $flashReady ? 'Clé présente. Un appel reste une proposition.' : 'Clé absente. Aucun texte n’est envoyé.' }}</p>
        </article>
        <article class="rounded-2xl border bg-white p-5 shadow-sm" x-bind:class="lane === 'haiku' ? 'border-[#143028]' : 'border-zinc-200'">
            <h2 class="text-base font-semibold">Claude Haiku — rédaction</h2>
            <p class="mt-2 text-sm leading-6 text-zinc-600">
                Modèle {{ $projection['haiku_model'] }}. {{ $projection['haiku_calls'] }} appels simulés sur l’année :
                une revue par jour et une rédaction par semaine. Chaque appel est estimé à 1 500 jetons lus et 400 jetons écrits,
                à 0,10 $ et 0,50 $ le million. Coût simulé : {{ number_format($projection['haiku_millionths'] / 1000000, 6, ',', ' ') }} $ par an,
                soit {{ number_format($projection['month_millionths'] / 1000000, 6, ',', ' ') }} $ par mois.
            </p>
            <p class="mt-3 text-sm text-zinc-600">{{ $haikuReady ? 'Clé présente. Un appel reste une proposition.' : 'Clé absente. Aucun texte n’est envoyé.' }}</p>
        </article>
        </section>
    </div>
</x-layouts.app>

<x-layouts.app>
    <p class="text-sm font-medium capitalize text-zinc-500">{{ $today }}</p>
    <x-ui.page-header class="mt-1" heading="{{ __('nav.home') }}">
        <x-slot:actions>
            @can('voir')
                <x-ui.icon-button tooltip="Ouvrir les avis" href="{{ url('/avis') }}">
                    <x-ui.icon name="document" />
                </x-ui.icon-button>
            @endcan
            @can('relais')
                <x-ui.icon-button tooltip="Transmettre un avis" href="{{ url('/relais') }}">
                    <x-ui.icon name="send" />
                </x-ui.icon-button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">
        Veille, réponse et suivi des marchés publics. Les avis du jour sont lus sur les sources publiques, puis préparés pour la revue de 5 h.
    </p>

    @can('voir')
    <section class="mt-8 grid gap-4 sm:grid-cols-3">
        <a href="{{ url('/avis') }}" class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-zinc-500">Avis en base</p>
            <p class="mt-2 text-3xl font-semibold tracking-tight">{{ number_format($noticeCount, 0, ',', ' ') }}</p>
        </a>
        <a href="{{ url('/avis') }}" class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-zinc-500">Éditions officielles</p>
            <p class="mt-2 text-3xl font-semibold tracking-tight">{{ number_format($editionCount, 0, ',', ' ') }}</p>
        </a>
        <a href="{{ url('/avis') }}" class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-zinc-500">Sources suivies</p>
            <p class="mt-2 text-3xl font-semibold tracking-tight">{{ number_format($sourceCount, 0, ',', ' ') }}</p>
        </a>
    </section>

    <section class="mt-4 grid gap-4 lg:grid-cols-2">
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold">Collecte</h2>
            <p class="mt-2 text-sm leading-6 text-zinc-600">
                Lectures à 3 h, 8 h, 12 h et 16 h, heure de Ouagadougou. L’édition du ministère fait foi.
                @if ($lastCollectedAt)
                    Dernière lecture le {{ \Illuminate\Support\Carbon::parse($lastCollectedAt)->timezone(config('vigimarches.timezone'))->format('d/m/Y à H:i') }}.
                @else
                    Aucune lecture n’a encore été lancée.
                @endif
            </p>
            <a href="{{ url('/avis') }}" class="mt-4 inline-block text-sm font-medium text-[#143028] underline decoration-[#143028]/30 underline-offset-4">Voir les sources</a>
        </article>
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold">Relais régional</h2>
            <p class="mt-2 text-sm leading-6 text-zinc-600">
                Un avis affiché seulement sur place se photographie ici. La photo reste sur l’appareil sans réseau, puis part dès que la connexion revient.
            </p>
            <a href="{{ url('/relais') }}" class="mt-4 inline-block text-sm font-medium text-[#143028] underline decoration-[#143028]/30 underline-offset-4">Transmettre un avis</a>
        </article>
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold">Qualification</h2>
            <p class="mt-2 text-sm leading-6 text-zinc-600">
                {{ $proposedCount }} avis ont un mot du profil écrit dans le texte, ou ont été retenus. La note est une proposition : un responsable la valide.
            </p>
            <a href="{{ url('/qualification') }}" class="mt-4 inline-block text-sm font-medium text-[#143028] underline decoration-[#143028]/30 underline-offset-4">Ouvrir la qualification</a>
        </article>
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold">Intelligence</h2>
            <p class="mt-2 text-sm leading-6 text-zinc-600">
                Gemini Flash relit les avis publics à 0 $. Claude Haiku garde les rédactions courtes. Le plafond simulé est de 40 $ par mois, soit 480 $ par an.
            </p>
            <a href="{{ url('/intelligence') }}" class="mt-4 inline-block text-sm font-medium text-[#143028] underline decoration-[#143028]/30 underline-offset-4">Voir le plafond</a>
        </article>
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold">Revue du jour</h2>
            <p class="mt-2 text-sm leading-6 text-zinc-600">
                @if ($reviewStatus === 'validee')
                    La revue d’aujourd’hui est validée.
                @elseif ($reviewStatus === 'proposee')
                    La revue d’aujourd’hui est proposée, en attente de validation.
                @else
                    La revue d’aujourd’hui n’est pas encore préparée.
                @endif
                {{ $reminderCount }} rappel(s) enregistré(s) pour cette date.
            </p>
            <a href="{{ url('/revue') }}" class="mt-4 inline-block text-sm font-medium text-[#143028] underline decoration-[#143028]/30 underline-offset-4">Ouvrir la revue</a>
        </article>
    </section>

    <section class="mt-8">
        <h2 class="text-base font-semibold">Environnement</h2>
        <p class="mt-1 text-sm text-zinc-500">Les briques nécessaires à la lecture et à l’envoi des documents.</p>
        <div class="mt-4">
            <livewire:stack-status />
        </div>
    </section>
    @endcan
</x-layouts.app>

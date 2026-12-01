<x-layouts.app title="Revue du jour">
    <h1 class="text-3xl font-semibold tracking-tight">Revue du jour</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">
        {{ $today }}, heure de Ouagadougou. La revue est préparée à 3 h 30 pour être prête avant 5 h.
        Elle ne contient que les avis retenus ou ceux dont un mot du profil de {{ $company->name }} est écrit.
        Les rappels J-10, J-5 et J-2 partent à 4 h pour les avis retenus.
    </p>

    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif

    <section class="mt-8 grid gap-4 sm:grid-cols-3">
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-zinc-500">Revue</p>
            <p class="mt-2 text-3xl font-semibold tracking-tight">
                @if ($review === null)
                    À préparer
                @elseif ($review->status === 'validee')
                    Validée
                @else
                    Proposée
                @endif
            </p>
            <p class="mt-2 text-sm text-zinc-600">{{ $review->notice_count ?? 0 }} avis dans le document</p>
        </article>
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-zinc-500">Avis à relire</p>
            <p class="mt-2 text-3xl font-semibold tracking-tight">{{ $proposed->count() }}</p>
        </article>
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-zinc-500">Rappels du jour</p>
            <p class="mt-2 text-3xl font-semibold tracking-tight">{{ $reminders->count() }}</p>
        </article>
    </section>

    <div class="mt-6 flex flex-wrap gap-3">
        <form method="post" action="{{ url('/revue') }}">
            @csrf
            <button class="rounded bg-[#143028] px-4 py-2 text-sm text-white" type="submit">Préparer la revue</button>
        </form>
        @if ($review?->document_path)
            <a class="rounded border border-zinc-300 bg-white px-4 py-2 text-sm" href="{{ url('/revue/document') }}">Télécharger le document</a>
            @if ($review->status !== 'validee')
                <form method="post" action="{{ url('/revue/valider') }}">
                    @csrf
                    <button class="rounded bg-zinc-900 px-4 py-2 text-sm text-white" type="submit">Valider la revue</button>
                </form>
            @endif
        @endif
    </div>

    <h2 class="mt-10 text-lg font-semibold">Avis de la revue</h2>
    <ul class="mt-3 space-y-2 text-sm">
        @forelse ($proposed as $qualification)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">{{ $qualification->notice->object }}</div>
                <div class="mt-1 text-zinc-600">
                    {{ $qualification->status === 'retenu' ? 'Retenu' : 'Proposé' }}
                    @if ($qualification->score !== null)
                        — note {{ $qualification->score }}
                    @endif
                    — {{ $qualification->justification }}
                </div>
            </li>
        @empty
            <li class="text-zinc-600">Aucun avis à mettre dans la revue.</li>
        @endforelse
    </ul>

    <h2 class="mt-10 text-lg font-semibold">Rappels</h2>
    <ul class="mt-3 space-y-2 text-sm">
        @forelse ($reminders as $reminder)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">J-{{ $reminder->offset_days }} — {{ $reminder->channel }} — {{ $reminder->notice->object }}</div>
                <div class="mt-1 text-zinc-600">{{ $reminder->status }}</div>
            </li>
        @empty
            <li class="text-zinc-600">Aucun rappel à cette date. Un rappel n’existe que pour un avis retenu dont la date limite tombe dans 10, 5 ou 2 jours.</li>
        @endforelse
    </ul>
</x-layouts.app>

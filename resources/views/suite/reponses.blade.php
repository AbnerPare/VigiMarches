<x-layouts.app title="Réponses">
    <h1 class="text-3xl font-semibold tracking-tight">Réponses et inscriptions</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">
        La lettre reprend le nom de l’entreprise et le titre. L’offre technique reste à rédiger : aucune expérience n’est ajoutée.
        Les prix affichés sont ceux saisis dans le coffre. Filinfo porte la mention « TVA non applicable ». La signature et le dépôt restent humains.
    </p>
    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif

    <form method="post" action="{{ url('/reponses') }}" enctype="multipart/form-data" class="mt-8 grid gap-4 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
        @csrf
        <label class="text-sm">Avis lié
            <select name="notice_id" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2">
                <option value="">Aucun</option>
                @foreach ($notices as $notice)
                    <option value="{{ $notice->id }}">{{ $notice->object }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">Titre <input name="title" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" required></label>
        <label class="text-sm">Texte de l’avis, collé ici <textarea name="source_text" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="5"></textarea></label>
        <label class="text-sm">Ou fichier texte / PDF <input name="file" type="file" class="mt-1 block w-full text-sm"></label>
        <button class="w-fit rounded bg-[#143028] px-4 py-2 text-sm text-white" type="submit">Préparer la réponse</button>
    </form>

    <ul class="mt-6 space-y-2 text-sm">
        @forelse ($responses as $response)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">{{ $response->title }} — {{ $response->status === 'validee' ? 'Validée' : 'Proposée' }}</div>
                <div class="mt-1 text-zinc-600">{{ $response->gaps === [] || $response->gaps === null ? 'Aucun manque relevé.' : implode(' · ', $response->gaps) }}</div>
                <div class="mt-3 flex flex-wrap gap-3">
                    <a class="rounded border border-zinc-300 bg-white px-4 py-2" href="{{ url('/reponses/'.$response->id.'/document') }}">Télécharger</a>
                    @if ($response->status !== 'validee')
                        <form method="post" action="{{ url('/reponses/'.$response->id.'/valider') }}">
                            @csrf
                            <button class="rounded bg-zinc-900 px-4 py-2 text-white" type="submit">Valider</button>
                        </form>
                    @endif
                </div>
            </li>
        @empty
            <li class="text-zinc-600">Aucune réponse préparée.</li>
        @endforelse
    </ul>

    <h2 class="mt-10 text-lg font-semibold">Inscriptions aux bases de prestataires</h2>
    <p class="mt-2 text-sm text-zinc-600">Seuls les avis qui parlent d’inscription, de répertoire ou de base de données sont proposés. Les domaines viennent du profil lorsqu’ils sont écrits dans l’avis.</p>
    <ul class="mt-3 space-y-2 text-sm">
        @forelse ($candidates as $notice)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">{{ $notice->object }}</div>
                <form class="mt-3" method="post" action="{{ url('/reponses/inscription/'.$notice->id) }}">
                    @csrf
                    <button class="rounded bg-[#143028] px-4 py-2 text-white" type="submit">Préparer l’inscription</button>
                </form>
            </li>
        @empty
            <li class="text-zinc-600">Aucun avis d’inscription lu.</li>
        @endforelse
    </ul>
    <ul class="mt-4 space-y-2 text-sm">
        @foreach ($registrations as $registration)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">{{ $registration->structure }}</div>
                <div class="mt-1 text-zinc-600">{{ $registration->domains === [] || $registration->domains === null ? 'Domaines : non écrits dans l’avis.' : implode(' ; ', $registration->domains) }}</div>
                <form method="post" action="{{ url('/reponses/registre/'.$registration->id) }}" class="mt-3 grid gap-2">
                    @csrf
                    <label>Dépôt humain <input type="date" name="deposited_on" class="mt-1 rounded border border-zinc-300 px-3 py-2" value="{{ $registration->deposited_on?->toDateString() }}"></label>
                    <label>Valable jusqu’au <input type="date" name="valid_until" class="mt-1 rounded border border-zinc-300 px-3 py-2" value="{{ $registration->valid_until?->toDateString() }}"></label>
                    <label>Récépissé <textarea name="receipt" class="mt-1 rounded border border-zinc-300 px-3 py-2" rows="2">{{ $registration->receipt }}</textarea></label>
                    <button class="w-fit rounded border border-zinc-300 px-4 py-2" type="submit">Enregistrer le dépôt</button>
                </form>
            </li>
        @endforeach
    </ul>
</x-layouts.app>

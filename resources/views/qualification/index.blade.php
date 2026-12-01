<x-layouts.app title="Qualification">
    <h1 class="text-3xl font-semibold tracking-tight">Qualification</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">
        La note est proposée à partir des mots du profil de {{ $company->name }} qui sont écrits dans l’avis.
        Un responsable retient ou écarte. La note d’opportunité reste vide tant que l’historique de concurrence n’existe pas.
    </p>

    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif

    <h2 class="mt-10 text-lg font-semibold">Profil de {{ $company->name }}</h2>
    <form class="mt-4 grid max-w-xl gap-3" method="post" action="{{ url('/qualification/profil') }}">
        @csrf
        <label class="text-sm font-medium">
            Domaines, un par ligne
            <textarea class="mt-1 block w-full rounded border border-zinc-300 px-3 py-2" name="domains" rows="4">{{ old('domains', implode("\n", $company->profile['domains'] ?? [])) }}</textarea>
        </label>
        <label class="text-sm font-medium">
            Mots-clés, un par ligne
            <textarea class="mt-1 block w-full rounded border border-zinc-300 px-3 py-2" name="keywords" rows="5">{{ old('keywords', implode("\n", $company->profile['keywords'] ?? [])) }}</textarea>
        </label>
        <label class="text-sm font-medium">
            Régions, une par ligne
            <textarea class="mt-1 block w-full rounded border border-zinc-300 px-3 py-2" name="regions" rows="3">{{ old('regions', implode("\n", $company->profile['regions'] ?? [])) }}</textarea>
        </label>
        <label class="text-sm font-medium">
            Agréments détenus, un par ligne
            <textarea class="mt-1 block w-full rounded border border-zinc-300 px-3 py-2" name="approvals" rows="3">{{ old('approvals', implode("\n", $company->profile['approvals'] ?? [])) }}</textarea>
        </label>
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="text-sm font-medium">
                Montant minimum
                <input class="mt-1 block w-full rounded border border-zinc-300 px-3 py-2" type="number" min="0" name="amount_min" value="{{ old('amount_min', $company->profile['amount_min'] ?? '') }}">
            </label>
            <label class="text-sm font-medium">
                Montant maximum
                <input class="mt-1 block w-full rounded border border-zinc-300 px-3 py-2" type="number" min="0" name="amount_max" value="{{ old('amount_max', $company->profile['amount_max'] ?? '') }}">
            </label>
        </div>
        @if ($errors->any())
            <p class="text-sm text-zinc-700">{{ $errors->first() }}</p>
        @endif
        <button class="w-fit rounded bg-zinc-900 px-4 py-2 text-sm text-white" type="submit">Enregistrer le profil</button>
    </form>

    <form class="mt-8" method="post" action="{{ url('/qualification') }}">
        @csrf
        <button class="rounded bg-[#143028] px-4 py-2 text-sm text-white" type="submit">Proposer les notes</button>
    </form>

    <div class="mt-6 overflow-x-auto rounded-lg border border-zinc-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 text-zinc-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Avis</th>
                    <th class="px-4 py-3 font-medium">Note</th>
                    <th class="px-4 py-3 font-medium">Opportunité</th>
                    <th class="px-4 py-3 font-medium">Décision</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($qualifications as $qualification)
                    <tr class="border-t border-zinc-200 align-top">
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $qualification->notice->object }}</div>
                            <div class="mt-1 text-zinc-600">{{ $qualification->justification }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $qualification->score === null ? 'Profil vide' : $qualification->score }}</td>
                        <td class="px-4 py-3 text-zinc-600">{{ $qualification->opportunity === null ? 'Historique indisponible' : $qualification->opportunity }}</td>
                        <td class="px-4 py-3">
                            @if ($qualification->status === 'retenu')
                                <div class="font-medium">Retenu</div>
                            @elseif ($qualification->status === 'ecarte')
                                <div class="font-medium">Écarté</div>
                            @else
                                <div class="text-zinc-600">Proposé</div>
                                <form class="mt-2" method="post" action="{{ url('/qualification/'.$qualification->id) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="retenu">
                                    <button class="rounded bg-zinc-900 px-4 py-2 text-sm text-white" type="submit">Retenir</button>
                                </form>
                                <form class="mt-2" method="post" action="{{ url('/qualification/'.$qualification->id) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="ecarte">
                                    <button class="rounded border border-zinc-300 bg-white px-4 py-2 text-sm" type="submit">Écarter</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-3 text-zinc-600" colspan="4">Aucune note pour le moment. Proposez les notes après la collecte.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>

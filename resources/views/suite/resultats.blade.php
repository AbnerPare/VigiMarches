<x-layouts.app title="Résultats">
    <h1 class="text-3xl font-semibold tracking-tight">Résultats</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">Le résultat, le rang, le motif et l’attributaire sont ceux que vous recopiez. Le délai de recours n’est calculé que si le texte écrit « délai de N jours ».</p>
    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif
    <form method="post" action="{{ url('/resultats') }}" class="mt-8 grid gap-4 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
        @csrf
        <label class="text-sm">Avis
            <select name="notice_id" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2">
                <option value="">Aucun</option>
                @foreach ($notices as $notice)
                    <option value="{{ $notice->id }}">{{ $notice->object }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">Autorité <input name="authority" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Objet <input name="object" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" required></label>
        <label class="text-sm">Résultat
            <select name="result" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2">
                <option value="">Non écrit</option>
                <option value="attribue">Attribué</option>
                <option value="rejete">Rejeté</option>
                <option value="infructueux">Infructueux</option>
            </select>
        </label>
        <label class="text-sm">Rang <input name="rank" type="number" min="1" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Motif <textarea name="motive" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="2"></textarea></label>
        <label class="text-sm">Date de publication <input type="date" name="published_on" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Attributaire écrit <input name="winner_name" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Texte source <textarea name="source_text" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="3"></textarea></label>
        <button class="w-fit rounded bg-[#143028] px-4 py-2 text-sm text-white" type="submit">Enregistrer le résultat</button>
    </form>
    <ul class="mt-6 space-y-2 text-sm">
        @forelse ($outcomes as $outcome)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">{{ $outcome->object }}</div>
                <div class="mt-1 text-zinc-600">
                    {{ $outcome->result ?: 'Résultat non écrit' }}
                    — recours {{ $outcome->appeal_on ? $outcome->appeal_on->format('d/m/Y') : 'délai non écrit' }}
                </div>
            </li>
        @empty
            <li class="text-zinc-600">Aucun résultat.</li>
        @endforelse
    </ul>
</x-layouts.app>

<x-layouts.app title="Textes">
    <h1 class="text-3xl font-semibold tracking-tight">Veille réglementaire</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">Un texte collé ici reste proposé. Il ne devient une règle de l’entreprise qu’après validation humaine.</p>
    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif
    <form method="post" action="{{ url('/reglementation') }}" class="mt-8 grid gap-4 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
        @csrf
        <label class="text-sm">Titre <input name="title" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" required></label>
        <label class="text-sm">Source <input name="source" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Date de publication <input type="date" name="published_on" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Résumé <textarea name="summary" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="2"></textarea></label>
        <label class="text-sm">Obligations lues <textarea name="obligations" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="2"></textarea></label>
        <label class="text-sm">Texte <textarea name="body" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="4"></textarea></label>
        <button class="w-fit rounded bg-[#143028] px-4 py-2 text-sm text-white" type="submit">Enregistrer le texte</button>
    </form>
    <ul class="mt-6 space-y-2 text-sm">
        @forelse ($texts as $text)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">{{ $text->title }} — {{ $text->status === 'validee' ? 'Validée' : 'Proposée' }}</div>
                <div class="mt-1 text-zinc-600">{{ $text->summary ?: 'Résumé non écrit.' }}</div>
                @if ($text->status !== 'validee')
                    <form class="mt-3" method="post" action="{{ url('/reglementation/'.$text->id.'/valider') }}">
                        @csrf
                        <button class="rounded bg-zinc-900 px-4 py-2 text-white" type="submit">Valider la règle</button>
                    </form>
                @endif
            </li>
        @empty
            <li class="text-zinc-600">Aucun texte.</li>
        @endforelse
    </ul>
</x-layouts.app>

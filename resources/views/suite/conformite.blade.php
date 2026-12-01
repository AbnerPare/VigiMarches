<x-layouts.app title="Conformité">
    <h1 class="text-3xl font-semibold tracking-tight">Conformité et recours</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">Le projet reprend les faits saisis. Il reste interne et rappelle qu’un conseil juridique doit le relire avant tout dépôt. Le logiciel ne dépose rien.</p>
    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif
    <form method="post" action="{{ url('/conformite') }}" class="mt-8 grid gap-4 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
        @csrf
        <label class="text-sm">Résultat concerné
            <select name="outcome_id" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2">
                <option value="">Aucun</option>
                @foreach ($outcomes as $outcome)
                    <option value="{{ $outcome->id }}">{{ $outcome->object }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">Titre <input name="title" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" required></label>
        <label class="text-sm">Article ou texte <input name="article" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Preuve <textarea name="proof" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="3"></textarea></label>
        <label class="text-sm">Source <input name="source" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <button class="w-fit rounded bg-[#143028] px-4 py-2 text-sm text-white" type="submit">Préparer le projet interne</button>
    </form>
    <ul class="mt-6 space-y-2 text-sm">
        @forelse ($appeals as $appeal)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">{{ $appeal->title }} — interne</div>
                <a class="mt-3 inline-block rounded border border-zinc-300 px-4 py-2" href="{{ url('/conformite/'.$appeal->id.'/document') }}">Télécharger</a>
            </li>
        @empty
            <li class="text-zinc-600">Aucun projet.</li>
        @endforelse
    </ul>
</x-layouts.app>

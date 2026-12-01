<x-layouts.app title="Concurrents">
    <h1 class="text-3xl font-semibold tracking-tight">Concurrents</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">
        Nombre de candidats non écrit dans les avis lus. Aucune niche n’est proposée.
        Une conclusion n’apparaît qu’à partir de trois participations enregistrées.
    </p>
    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif
    <form method="post" action="{{ url('/concurrents') }}" class="mt-8 grid gap-4 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
        @csrf
        <label class="text-sm">Concurrent <input name="name" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" required></label>
        <label class="text-sm">Autorité <input name="authority" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Objet publié <input name="object" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" required></label>
        <label class="text-sm">Lot <input name="lot" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Montant prévisionnel lu <input type="number" name="forecast_amount" min="0" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Montant lu <input type="number" name="read_amount" min="0" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Montant corrigé <input type="number" name="corrected_amount" min="0" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Rang <input type="number" name="rank" min="1" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="won" value="1"> Attribué, si c’est écrit</label>
        <label class="text-sm">Motif <textarea name="motive" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="2"></textarea></label>
        <label class="text-sm">Groupement <input name="grouping" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Source <input name="source_note" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <button class="w-fit rounded bg-[#143028] px-4 py-2 text-sm text-white" type="submit">Enregistrer la participation</button>
    </form>
    <ul class="mt-6 space-y-2 text-sm">
        @forelse ($competitors as $row)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">{{ $row['model']->name }}</div>
                <div class="mt-1 text-zinc-600">{{ $row['wins'] }} gain(s), {{ $row['total'] }} participation(s). {{ $row['conclusion'] }}</div>
            </li>
        @empty
            <li class="text-zinc-600">Aucune participation enregistrée.</li>
        @endforelse
    </ul>
</x-layouts.app>

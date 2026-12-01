<x-layouts.app title="Exécution">
    <h1 class="text-3xl font-semibold tracking-tight">Exécution</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">Contrat, ordre de service, livrable, réception, facture et paiement. Une facture de Filinfo porte « TVA non applicable ». Les montants sont ceux que vous saisissez.</p>
    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif
    <form method="post" action="{{ url('/execution') }}" class="mt-8 grid gap-4 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
        @csrf
        <label class="text-sm">Résultat attribué
            <select name="outcome_id" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2">
                <option value="">Aucun</option>
                @foreach ($outcomes as $outcome)
                    <option value="{{ $outcome->id }}">{{ $outcome->object }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">Titre <input name="title" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" required></label>
        <label class="text-sm">Étape
            <select name="kind" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2">
                <option value="contrat">Contrat</option>
                <option value="ordre">Ordre de service</option>
                <option value="livrable">Livrable</option>
                <option value="reception">Réception</option>
                <option value="facture">Facture</option>
                <option value="paiement">Paiement</option>
            </select>
        </label>
        <label class="text-sm">Échéance <input type="date" name="due_on" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Montant <input type="number" name="amount" min="0" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Note <textarea name="note" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="2"></textarea></label>
        <label class="text-sm">Fait le <input type="date" name="done_on" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <button class="w-fit rounded bg-[#143028] px-4 py-2 text-sm text-white" type="submit">Enregistrer l’étape</button>
    </form>
    <ul class="mt-6 space-y-2 text-sm">
        @forelse ($events as $event)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">{{ $event->title }}</div>
                <div class="mt-1 text-zinc-600">{{ $event->kind }} {{ $event->note }}</div>
            </li>
        @empty
            <li class="text-zinc-600">Aucune étape.</li>
        @endforelse
    </ul>
</x-layouts.app>

<x-layouts.app title="Coffre">
    <h1 class="text-3xl font-semibold tracking-tight">Coffre documentaire</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">
        Pièces administratives, références, CV, moyens et grilles tarifaires déposés par l’entreprise.
        Un rappel est préparé 30 jours avant l’échéance écrite. Aucun document n’est inventé.
    </p>
    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif

    <form method="post" action="{{ url('/coffre') }}" enctype="multipart/form-data" class="mt-8 grid gap-4 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
        @csrf
        <label class="text-sm">Type
            <select name="kind" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2">
                <option value="piece">Pièce administrative</option>
                <option value="reference">Référence</option>
                <option value="cv">CV</option>
                <option value="moyen">Moyen</option>
                <option value="tarif">Ligne tarifaire</option>
                <option value="texte">Texte réglementaire</option>
            </select>
        </label>
        <label class="text-sm">Libellé <input name="label" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" required></label>
        <label class="text-sm">Détail <textarea name="detail" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="2"></textarea></label>
        <label class="text-sm">Montant, pour une ligne tarifaire seulement <input name="amount" type="number" min="0" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Échéance <input name="expires_on" type="date" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Fichier <input name="file" type="file" class="mt-1 block w-full text-sm"></label>
        <button class="w-fit rounded bg-[#143028] px-4 py-2 text-sm text-white" type="submit">Déposer dans le coffre</button>
    </form>

    <h2 class="mt-10 text-lg font-semibold">À renouveler aujourd’hui</h2>
    <ul class="mt-3 space-y-2 text-sm">
        @forelse ($reminders as $reminder)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">{{ $reminder->item->label }} — {{ $reminder->status }}</li>
        @empty
            <li class="text-zinc-600">Aucun rappel pour aujourd’hui.</li>
        @endforelse
    </ul>

    <h2 class="mt-10 text-lg font-semibold">Contenu</h2>
    <ul class="mt-3 space-y-2 text-sm">
        @forelse ($items as $item)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">{{ $item->label }}</div>
                <div class="mt-1 text-zinc-600">
                    {{ $item->kind }}
                    @if ($item->amount !== null)
                        — {{ number_format($item->amount, 0, ',', ' ') }} FCFA
                    @endif
                    @if ($item->expires_on)
                        — échéance {{ $item->expires_on->format('d/m/Y') }}
                    @endif
                </div>
            </li>
        @empty
            <li class="text-zinc-600">Le coffre est vide.</li>
        @endforelse
    </ul>
</x-layouts.app>

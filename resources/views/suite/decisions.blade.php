<x-layouts.app title="Décision">
    <h1 class="text-3xl font-semibold tracking-tight">Décision de répondre</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">
        Écran de {{ $company->name }}. La note d’intérêt, la capacité, les pièces, les partenaires et les risques sont proposés ici.
        Une personne signe la décision. Deux entreprises ne répondent pas séparément au même avis sans accord de la direction.
    </p>
    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif

    <form method="post" action="{{ url('/decision') }}" class="mt-8 grid gap-4 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
        @csrf
        <label class="text-sm">Avis
            <select name="notice_id" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" required>
                @foreach ($notices as $notice)
                    <option value="{{ $notice->id }}">{{ $notice->object }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">Intérêt <textarea name="interest" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="2"></textarea></label>
        <label class="text-sm">Capacité <textarea name="capacity" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="2"></textarea></label>
        <label class="text-sm">Pièces <textarea name="pieces_note" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="2"></textarea></label>
        <label class="text-sm">Partenaires <textarea name="partners" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="2"></textarea></label>
        <label class="text-sm">Risques <textarea name="risks" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="2"></textarea></label>
        <label class="text-sm">Choix
            <select name="choice" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" required>
                <option value="repondre">Répondre</option>
                <option value="attendre">Attendre</option>
                <option value="renoncer">Renoncer</option>
                <option value="groupement">Groupement</option>
            </select>
        </label>
        <label class="text-sm">Motif <textarea name="motive" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="2" required></textarea></label>
        <label class="text-sm">Nom de la personne qui décide <input name="author_name" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" required></label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="direction" value="1"> La direction autorise deux réponses séparées</label>
        <button class="w-fit rounded bg-[#143028] px-4 py-2 text-sm text-white" type="submit">Enregistrer la décision</button>
    </form>

    <h2 class="mt-10 text-lg font-semibold">Décisions de {{ $company->name }}</h2>
    <ul class="mt-3 space-y-2 text-sm">
        @forelse ($decisions as $decision)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">{{ $decision->notice->object }}</div>
                <div class="mt-1 text-zinc-600">{{ $decision->choice }} — {{ $decision->author_name }} — {{ $decision->motive }}</div>
                @if ($decision->blocked_reason)
                    <div class="mt-1 text-zinc-600">{{ $decision->blocked_reason }}</div>
                @endif
            </li>
        @empty
            <li class="text-zinc-600">Aucune décision enregistrée.</li>
        @endforelse
    </ul>
</x-layouts.app>

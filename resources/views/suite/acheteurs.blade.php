<x-layouts.app title="Acheteurs">
    <h1 class="text-3xl font-semibold tracking-tight">Acheteurs</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">Le nom vient de l’autorité écrite dans l’avis. Le téléphone n’est recopié que s’il est déjà présent. Les lieux de retrait et de dépôt vides sont complétés depuis l’avis.</p>
    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif
    <form method="post" action="{{ url('/acheteurs/synchroniser') }}" class="mt-6">
        @csrf
        <button class="rounded bg-[#143028] px-4 py-2 text-sm text-white" type="submit">Reprendre les autorités des avis</button>
    </form>
    <ul class="mt-6 space-y-2 text-sm">
        @forelse ($buyers as $buyer)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">{{ $buyer->name }}</div>
                <div class="mt-1 text-zinc-600">
                    Téléphone : {{ $buyer->phone ?: 'non écrit' }}.
                    Retrait : {{ $buyer->withdrawal_place ?: 'non écrit' }}.
                    Dépôt : {{ $buyer->submission_place ?: 'non écrit' }}.
                    {{ $buyer->contacts_count }} relation(s).
                </div>
                <form method="post" action="{{ url('/acheteurs/relation') }}" class="mt-3 grid gap-2">
                    @csrf
                    <input type="hidden" name="buyer_id" value="{{ $buyer->id }}">
                    <select name="kind" class="rounded border border-zinc-300 px-3 py-2">
                        <option value="contact">Contact</option>
                        <option value="rendez_vous">Rendez-vous</option>
                        <option value="presentation">Présentation</option>
                        <option value="echange">Échange</option>
                    </select>
                    <textarea name="note" class="rounded border border-zinc-300 px-3 py-2" rows="2" required placeholder="Note"></textarea>
                    <input type="date" name="happened_on" class="rounded border border-zinc-300 px-3 py-2">
                    <input name="owner_name" class="rounded border border-zinc-300 px-3 py-2" placeholder="Personne">
                    <button class="w-fit rounded border border-zinc-300 px-4 py-2" type="submit">Noter la relation</button>
                </form>
            </li>
        @empty
            <li class="text-zinc-600">Aucun acheteur.</li>
        @endforelse
    </ul>
</x-layouts.app>

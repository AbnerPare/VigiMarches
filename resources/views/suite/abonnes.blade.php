<x-layouts.app title="Abonnés">
    <h1 class="text-3xl font-semibold tracking-tight">Abonnés</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">
        Un abonné reste en attente tant qu’il n’est pas validé. L’alerte ne contient que l’objet et la date limite.
        Le paiement mobile n’est pas configuré. Aucun envoi ne part sans une seconde validation, et aucun canal d’envoi n’est branché.
    </p>
    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif
    <form method="post" action="{{ url('/abonnes') }}" class="mt-8 grid gap-4 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
        @csrf
        <label class="text-sm">Nom <input name="name" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" required></label>
        <label class="text-sm">Courriel <input name="email" type="email" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" required></label>
        <label class="text-sm">Téléphone <input name="phone" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2"></label>
        <label class="text-sm">Domaines, un par ligne <textarea name="domains" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="2"></textarea></label>
        <label class="text-sm">Régions, une par ligne <textarea name="regions" class="mt-1 w-full rounded border border-zinc-300 px-3 py-2" rows="2"></textarea></label>
        <p class="text-sm text-zinc-600">Paiement mobile non configuré.</p>
        <button class="w-fit rounded bg-[#143028] px-4 py-2 text-sm text-white" type="submit">Enregistrer l’abonné</button>
    </form>
    @foreach ($subscribers as $subscriber)
        <article class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">
            <div class="font-medium">{{ $subscriber->name }} — {{ $subscriber->status === 'valide' ? 'Validé' : 'En attente' }}</div>
            @if ($subscriber->status !== 'valide')
                <form class="mt-3" method="post" action="{{ url('/abonnes/'.$subscriber->id.'/valider') }}">
                    @csrf
                    <button class="rounded bg-zinc-900 px-4 py-2 text-white" type="submit">Valider l’abonné</button>
                </form>
            @else
                <form class="mt-3 grid gap-2" method="post" action="{{ url('/abonnes/alerte') }}">
                    @csrf
                    <input type="hidden" name="subscriber_id" value="{{ $subscriber->id }}">
                    <select name="notice_id" class="rounded border border-zinc-300 px-3 py-2">
                        @foreach ($notices as $notice)
                            <option value="{{ $notice->id }}">{{ $notice->object }}</option>
                        @endforeach
                    </select>
                    <button class="w-fit rounded bg-[#143028] px-4 py-2 text-white" type="submit">Préparer l’alerte</button>
                </form>
            @endif
            @foreach ($subscriber->alerts as $alert)
                <div class="mt-3 text-zinc-600">{{ $alert->body }} — {{ $alert->status === 'validee_non_envoyee' ? 'Validée, non envoyée' : 'En attente' }}</div>
                @if ($alert->status === 'en_attente')
                    <form class="mt-2" method="post" action="{{ url('/abonnes/alertes/'.$alert->id.'/valider') }}">
                        @csrf
                        <button class="rounded border border-zinc-300 px-4 py-2" type="submit">Valider l’alerte</button>
                    </form>
                @endif
            @endforeach
        </article>
    @endforeach
</x-layouts.app>

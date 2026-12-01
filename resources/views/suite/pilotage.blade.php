<x-layouts.app title="Pilotage">
    <h1 class="text-3xl font-semibold tracking-tight">Pilotage</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">Les chiffres viennent des tables déjà remplies. Aucun taux n’est estimé. Le fichier est préparé pour Filinfo Pilotage, sans envoi automatique.</p>
    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif
    <section class="mt-8 grid gap-4 sm:grid-cols-3">
        @foreach ($figures as $label => $value)
            <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-zinc-500">{{ $label }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight">{{ $value }}</p>
            </article>
        @endforeach
    </section>
    <a class="mt-6 inline-block rounded bg-[#143028] px-4 py-2 text-sm text-white" href="{{ url('/pilotage/export') }}">Télécharger la situation</a>
</x-layouts.app>

<x-layouts.app title="{{ __('nav.pilotage') }}">
    <x-ui.page-header heading="{{ __('nav.pilotage') }}">
        <x-slot:actions>
            <x-ui.icon-button tooltip="Télécharger la situation" href="{{ url('/pilotage/export') }}">
                <x-ui.icon name="download" />
            </x-ui.icon-button>
        </x-slot:actions>
    </x-ui.page-header>
    <p class="mt-3 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Les chiffres viennent des tables déjà remplies. Aucun taux n’est estimé. Le fichier est préparé pour Filinfo Pilotage, sans envoi automatique.</p>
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
</x-layouts.app>

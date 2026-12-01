<x-layouts.app title="Suivi des relais">
    <h1 class="text-3xl font-semibold tracking-tight">Validation des relais</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">Une photo déjà reçue avec le même lieu et la même note est marquée doublon. Le texte lu n’apparaît que si la reconnaissance d’image est installée.</p>
    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif
    <ul class="mt-8 space-y-2 text-sm">
        @forelse ($reports as $report)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">{{ $report->place ?: 'Lieu non écrit' }} — {{ $report->status === 'doublon' ? 'Doublon' : ($report->status === 'valide' ? 'Validé' : 'Reçu') }}</div>
                <div class="mt-1 text-zinc-600">{{ $report->note ?: 'Note non écrite' }}</div>
                <div class="mt-1 text-zinc-600">{{ $report->read_text ?: 'Photo non lue' }}</div>
                @if ($report->status === 'recu')
                    <form class="mt-3" method="post" action="{{ url('/relais/suivi/'.$report->id.'/valider') }}">
                        @csrf
                        <button class="rounded bg-[#143028] px-4 py-2 text-white" type="submit">Valider</button>
                    </form>
                @endif
            </li>
        @empty
            <li class="text-zinc-600">Aucun relais reçu.</li>
        @endforelse
    </ul>
</x-layouts.app>

<x-layouts.app title="Travail">
    <h1 class="text-3xl font-semibold tracking-tight">Rétroplanning</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">
        Les dates sont proposées à partir de la date limite écrite : achat 15 jours avant, caution 10 jours, rédaction 7 jours, signatures 2 jours, dépôt le jour limite.
        Sans date limite écrite, aucune échéance n’est créée.
    </p>
    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif
    <ul class="mt-8 space-y-2 text-sm">
        @foreach ($notices as $notice)
            <li class="flex flex-wrap items-center justify-between gap-3 rounded border border-zinc-200 bg-white px-4 py-3">
                <span>{{ $notice->object }} — limite {{ $notice->deadline_on?->format('d/m/Y') }}</span>
                <form method="post" action="{{ url('/travail/plan/'.$notice->id) }}">
                    @csrf
                    <button class="rounded bg-[#143028] px-4 py-2 text-white" type="submit">Proposer les échéances</button>
                </form>
            </li>
        @endforeach
    </ul>
    <h2 class="mt-10 text-lg font-semibold">Tâches</h2>
    <ul class="mt-3 space-y-2 text-sm">
        @forelse ($tasks as $task)
            <li class="rounded border border-zinc-200 bg-white px-4 py-3">
                <div class="font-medium">{{ $task->label }} — {{ $task->due_on?->format('d/m/Y') }}</div>
                <div class="mt-1 text-zinc-600">{{ $task->notice->object }} — {{ $task->status === 'faite' ? 'Faite' : 'À faire' }}</div>
                @if ($task->status !== 'faite')
                    <form class="mt-3" method="post" action="{{ url('/travail/'.$task->id.'/faite') }}">
                        @csrf
                        <button class="rounded border border-zinc-300 px-4 py-2" type="submit">Marquer faite</button>
                    </form>
                @endif
            </li>
        @empty
            <li class="text-zinc-600">Aucune tâche.</li>
        @endforelse
    </ul>
</x-layouts.app>

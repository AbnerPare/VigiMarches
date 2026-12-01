<x-layouts.app title="Avis">
    <h1 class="text-3xl font-semibold tracking-tight">Avis recueillis</h1>
    <p class="mt-3 max-w-2xl text-zinc-600">
        Les sources publiques sont lues à 3 h, 8 h, 12 h et 16 h, heure de Ouagadougou.
        L’édition du ministère fait foi. Une annonce vue aussi ailleurs reste une seule fiche, et un écart est signalé.
        Un champ qui n’est pas écrit sur la source reste vide.
        Les pièces affichées sont celles écrites dans le texte de l’avis.
    </p>

    @if (session('status'))
        <p class="mt-4 rounded border border-zinc-200 bg-white px-4 py-3 text-sm">{{ session('status') }}</p>
    @endif

    <form class="mt-6" method="post" action="{{ url('/avis/collecte') }}">
        @csrf
        <button class="rounded bg-zinc-900 px-4 py-2 text-sm text-white" type="submit">Recueillir maintenant</button>
    </form>

    @if ($gaps !== [])
        <p class="mt-6 text-sm text-zinc-800">
            Numéros absents dans la suite officielle déjà recueillie :
            {{ collect($gaps)->take(20)->implode(', ') }}@if (count($gaps) > 20)…@endif
        </p>
    @endif

    <h2 class="mt-10 text-lg font-semibold">Sources</h2>
    <div class="mt-3 overflow-x-auto rounded-lg border border-zinc-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 text-zinc-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Source</th>
                    <th class="px-4 py-3 font-medium">Famille</th>
                    <th class="px-4 py-3 font-medium">Dernière lecture</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sources as $source)
                    <tr class="border-t border-zinc-200">
                        <td class="px-4 py-3">
                            <a class="font-medium" href="{{ $source->url }}">{{ $source->name }}</a>
                            <div class="text-zinc-500">{{ $source->official ? 'Fait foi' : 'Source complémentaire' }}</div>
                            @if ($source->last_error)
                                <div class="mt-1 text-zinc-700">{{ $source->last_error }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $source->category->label() }}</td>
                        <td class="px-4 py-3 text-zinc-600">{{ $source->last_collected_at?->timezone(config('vigimarches.timezone'))->format('d/m/Y H:i') ?? 'Pas encore' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h2 class="mt-10 text-lg font-semibold">Ajouter une page</h2>
    <p class="mt-2 max-w-2xl text-sm text-zinc-600">
        Journal, site de l’État, entreprise, organisation ou bailleur. La page doit être publique et contenir des liens vers des avis.
    </p>
    <form class="mt-4 grid max-w-xl gap-3" method="post" action="{{ url('/avis/sources') }}">
        @csrf
        <label class="text-sm font-medium">
            Nom
            <input class="mt-1 block w-full rounded border border-zinc-300 px-3 py-2" type="text" name="name" value="{{ old('name') }}" required>
        </label>
        <label class="text-sm font-medium">
            Adresse
            <input class="mt-1 block w-full rounded border border-zinc-300 px-3 py-2" type="url" name="url" value="{{ old('url') }}" placeholder="https://" required>
        </label>
        <label class="text-sm font-medium">
            Famille
            <select class="mt-1 block w-full rounded border border-zinc-300 px-3 py-2" name="category" required>
                @foreach ($categories as $category)
                    <option value="{{ $category->value }}" @selected(old('category') === $category->value)>{{ $category->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="official" value="1" @checked(old('official'))>
            Cette source fait foi
        </label>
        @if ($errors->any())
            <p class="text-sm text-zinc-700">{{ $errors->first() }}</p>
        @endif
        <button class="w-fit rounded bg-zinc-900 px-4 py-2 text-sm text-white" type="submit">Ajouter</button>
    </form>

    <h2 class="mt-10 text-lg font-semibold">Dernières éditions officielles</h2>
    <ul class="mt-3 space-y-2 text-sm">
        @forelse ($editions as $edition)
            <li>
                <a href="{{ $edition->document_url }}">{{ $edition->title }}</a>
                <span class="text-zinc-500">— {{ $edition->source->name }}</span>
                @if ($edition->text_status === 'lu')
                    <div class="text-zinc-600">Texte lu{{ $edition->text_note ? ' — '.$edition->text_note : '' }}</div>
                @elseif ($edition->text_status === 'illisible')
                    <div class="text-zinc-600">{{ $edition->text_note ?: 'PDF non lu' }}</div>
                @endif
            </li>
        @empty
            <li class="text-zinc-600">Aucune édition recueillie.</li>
        @endforelse
    </ul>

    <h2 class="mt-10 text-lg font-semibold">Avis</h2>
    <div class="mt-3 overflow-x-auto rounded-lg border border-zinc-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 text-zinc-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Objet</th>
                    <th class="px-4 py-3 font-medium">Pièces et dossier</th>
                    <th class="px-4 py-3 font-medium">Autorité</th>
                    <th class="px-4 py-3 font-medium">Référence</th>
                    <th class="px-4 py-3 font-medium">Sources</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($notices as $notice)
                    <tr class="border-t border-zinc-200 align-top">
                        <td class="px-4 py-3">
                            <a href="{{ $notice->sightings->first()?->url ?? '#' }}">{{ $notice->object }}</a>
                            @if ($notice->published_on)
                                <div class="text-zinc-500">{{ $notice->published_on->format('d/m/Y') }}</div>
                            @endif
                            @if ($notice->details === null)
                                <div class="mt-1 text-zinc-500">Champs pas encore lus</div>
                            @else
                                <div class="mt-1 text-zinc-600">Date limite : {{ $notice->deadline_on?->format('d/m/Y') ?? 'non écrit' }}</div>
                                @foreach ([
                                    'deadline_time' => 'Heure limite',
                                    'estimated_amount' => 'Montant prévisionnel',
                                    'dossier_price' => 'Prix du dossier',
                                    'guarantee' => 'Caution',
                                    'withdrawal_place' => 'Lieu de retrait',
                                    'submission_place' => 'Lieu de dépôt',
                                    'conditions' => 'Conditions',
                                    'source_page' => 'Page',
                                ] as $key => $label)
                                    @php $value = $notice->details[$key] ?? null; @endphp
                                    <div class="text-zinc-600">{{ $label }} : {{ is_string($value) && $value !== '' ? $value : 'non écrit' }}</div>
                                @endforeach
                                <div class="text-zinc-600">Lots : {{ isset($notice->details['lots']) ? implode(' ; ', $notice->details['lots']) : 'non écrit' }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($notice->requirements === null)
                                <span class="text-zinc-500">Pas encore lu</span>
                            @elseif ($notice->requirements === [])
                                <span class="text-zinc-600">Non écrit dans l’avis</span>
                            @else
                                @foreach (['remettre' => 'À remettre', 'retirer' => 'À retirer'] as $kind => $heading)
                                    @php $items = collect($notice->requirements)->where('kind', $kind) @endphp
                                    @if ($items->isNotEmpty())
                                        <div class="{{ $kind === 'retirer' ? 'mt-2' : '' }} font-medium">{{ $heading }}</div>
                                        @foreach ($items as $item)
                                            <div class="mt-1 text-zinc-700">– {{ $item['label'] }}</div>
                                        @endforeach
                                    @endif
                                @endforeach
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $notice->authority }}</td>
                        <td class="px-4 py-3">
                            {{ $notice->reference }}
                            @if ($notice->quotidien_number)
                                <div class="text-zinc-500">Quotidien n°{{ $notice->quotidien_number }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            {{ $notice->sightings->map(fn ($sighting) => $sighting->source->name)->unique()->implode(', ') }}
                            @foreach ($notice->sightings->whereNotNull('discrepancy') as $sighting)
                                <div class="mt-1 text-zinc-700">{{ $sighting->discrepancy }}</div>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-3 text-zinc-600" colspan="5">Aucun avis pour le moment.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>

@php
    $headings ??= true;
    $sections = [
        'qualification' => $qualifications ?? null,
        'decision' => $decisions ?? null,
        'response' => $responses ?? null,
        'registration' => $registrations ?? null,
        'tasks' => $tasks ?? null,
        'alerts' => $alerts ?? null,
    ];
@endphp
@foreach ($sections as $section => $records)
    @continue($records === null)
    <section>
        @if ($headings)
            <h3 class="font-semibold text-gray-950 dark:text-white">{{ __('drawer.'.$section) }}</h3>
        @endif
        @forelse ($records as $record)
            @switch($section)
                @case('qualification')
                    <a class="mt-1 block hover:underline" href="{{ url('/qualification') }}">{{ $record->status }} — {{ $record->score ?? __('ui.not_written') }}</a>
                    @break
                @case('decision')
                    <a class="mt-1 block hover:underline" href="{{ url('/decision?decision='.$record->id) }}">{{ $record->choice }} — {{ $record->motive }}</a>
                    @break
                @case('response')
                    <a class="mt-1 block hover:underline" href="{{ url('/reponses?reponse='.$record->id) }}">{{ $record->title }} — {{ $record->status }}</a>
                    @break
                @case('registration')
                    <a class="mt-1 block hover:underline" href="{{ url('/reponses') }}">{{ $record->structure }}</a>
                    @break
                @case('tasks')
                    <a class="mt-1 block hover:underline" href="{{ url('/travail') }}">{{ $record->label }} — {{ $record->status }}</a>
                    @break
                @case('alerts')
                    <a class="mt-1 block hover:underline" href="{{ url('/abonnes?abonne='.$record->subscriber_id) }}">{{ $record->subscriber?->name }} — {{ $record->status }}</a>
                    @break
            @endswitch
        @empty
            <p class="mt-1 text-gray-500">{{ __('drawer.'.$section.'_empty') }}</p>
        @endforelse
    </section>
@endforeach

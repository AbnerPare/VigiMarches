@isset($qualifications)
    <section>
        <h3 class="font-semibold text-gray-950 dark:text-white">{{ __('drawer.qualification') }}</h3>
        @forelse ($qualifications as $qualification)
            <a class="mt-1 block hover:underline" href="{{ url('/qualification') }}">{{ $qualification->status }} — {{ $qualification->score ?? __('ui.not_written') }}</a>
        @empty
            <p class="mt-1 text-gray-500">{{ __('ui.not_written') }}</p>
        @endforelse
    </section>
@endisset
@isset($decisions)
    <section>
        <h3 class="font-semibold text-gray-950 dark:text-white">{{ __('drawer.decision') }}</h3>
        @forelse ($decisions as $decision)
            <a class="mt-1 block hover:underline" href="{{ url('/decision?decision='.$decision->id) }}">{{ $decision->choice }} — {{ $decision->motive }}</a>
        @empty
            <p class="mt-1 text-gray-500">{{ __('ui.not_written') }}</p>
        @endforelse
    </section>
@endisset
@isset($responses)
    <section>
        <h3 class="font-semibold text-gray-950 dark:text-white">{{ __('drawer.response') }}</h3>
        @forelse ($responses as $response)
            <a class="mt-1 block hover:underline" href="{{ url('/reponses?reponse='.$response->id) }}">{{ $response->title }} — {{ $response->status }}</a>
        @empty
            <p class="mt-1 text-gray-500">{{ __('ui.not_written') }}</p>
        @endforelse
    </section>
@endisset
@isset($registrations)
    <section>
        <h3 class="font-semibold text-gray-950 dark:text-white">{{ __('drawer.registration') }}</h3>
        @forelse ($registrations as $registration)
            <a class="mt-1 block hover:underline" href="{{ url('/reponses') }}">{{ $registration->structure }}</a>
        @empty
            <p class="mt-1 text-gray-500">{{ __('ui.not_written') }}</p>
        @endforelse
    </section>
@endisset
@isset($tasks)
    <section>
        <h3 class="font-semibold text-gray-950 dark:text-white">{{ __('drawer.tasks') }}</h3>
        @forelse ($tasks as $task)
            <a class="mt-1 block hover:underline" href="{{ url('/travail') }}">{{ $task->label }} — {{ $task->status }}</a>
        @empty
            <p class="mt-1 text-gray-500">{{ __('ui.not_written') }}</p>
        @endforelse
    </section>
@endisset
@isset($alerts)
    <section>
        <h3 class="font-semibold text-gray-950 dark:text-white">{{ __('drawer.alerts') }}</h3>
        @forelse ($alerts as $alert)
            <a class="mt-1 block hover:underline" href="{{ url('/abonnes?abonne='.$alert->subscriber_id) }}">{{ $alert->subscriber?->name }} — {{ $alert->status }}</a>
        @empty
            <p class="mt-1 text-gray-500">{{ __('ui.not_written') }}</p>
        @endforelse
    </section>
@endisset

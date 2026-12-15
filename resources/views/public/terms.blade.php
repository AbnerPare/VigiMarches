@extends('public.layout', ['title' => __('Conditions d’utilisation')])

@section('content')
    <section class="vm-section">
        <div class="vm-wrap vm-prose vm-reveal is-in">
            <h1>{{ __('Conditions d’utilisation') }}</h1>
            <p>{{ __('L’accès se fait avec le compte remis par l’équipe.') }}</p>
            <p>{{ __('L’édition du ministère fait foi.') }}</p>
            <p>{{ __('Un champ absent de la source reste vide.') }}</p>
        </div>
    </section>
@endsection

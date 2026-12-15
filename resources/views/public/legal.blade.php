@extends('public.layout', ['title' => __('Mentions légales')])

@section('content')
    <section class="vm-section">
        <div class="vm-wrap vm-prose vm-reveal is-in">
            <h1>{{ __('Mentions légales') }}</h1>
            <p>{{ __('VigiMarchés est un service de veille des marchés publics.') }}</p>
            <p>{{ __('L’hébergement est assuré par Render.') }}</p>
            <p>{{ __('Les comptes sont ouverts par l’équipe. Il n’y a pas d’inscription publique.') }}</p>
        </div>
    </section>
@endsection

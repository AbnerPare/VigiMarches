@extends('public.layout', ['title' => __('Confidentialité')])

@section('content')
    <section class="vm-section">
        <div class="vm-wrap vm-prose vm-reveal is-in">
            <h1>{{ __('Confidentialité') }}</h1>
            <p>{{ __('Le compte enregistre le nom, le courriel et l’entreprise.') }}</p>
            <p>{{ __('Une session et un cookie de langue sont déposés sur l’appareil.') }}</p>
            <p>{{ __('Les avis proviennent de sources publiques.') }}</p>
            <p>{{ __('Aucun traceur publicitaire n’est déposé.') }}</p>
        </div>
    </section>
@endsection

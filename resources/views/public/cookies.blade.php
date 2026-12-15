@extends('public.layout', ['title' => __('Cookies')])

@section('content')
    <section class="vm-section">
        <div class="vm-wrap vm-prose vm-reveal is-in">
            <h1>{{ __('Cookies') }}</h1>
            <p>{{ __('Le cookie de session maintient la connexion.') }}</p>
            <p>{{ __('Le cookie de langue retient le français ou l’anglais.') }}</p>
            <p>{{ __('Ces cookies sont nécessaires au service.') }}</p>
        </div>
    </section>
@endsection
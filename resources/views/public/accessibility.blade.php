@extends('public.layout', ['title' => __('Accessibilité')])

@section('content')
    <section class="vm-section">
        <div class="vm-wrap vm-prose vm-reveal is-in">
            <h1>{{ __('Accessibilité') }}</h1>
            <p>{{ __('Les pages se parcourent au clavier.') }}</p>
            <p>{{ __('Le contraste du texte vise un niveau lisible.') }}</p>
        </div>
    </section>
@endsection

@php
    $map = config('vigimarches.contact.map');
    $lat = (float) $map['lat'];
    $lng = (float) $map['lng'];
    $label = (string) $map['label'];
    $delta = 0.035;
    $bbox = implode('%2C', [
        number_format($lng - $delta, 5, '.', ''),
        number_format($lat - $delta, 5, '.', ''),
        number_format($lng + $delta, 5, '.', ''),
        number_format($lat + $delta, 5, '.', ''),
    ]);
    $marker = number_format($lat, 5, '.', '').'%2C'.number_format($lng, 5, '.', '');
    $mapEmbed = 'https://www.openstreetmap.org/export/embed.html?bbox='.$bbox.'&layer=mapnik&marker='.$marker;
    $mapLink = 'https://www.openstreetmap.org/?mlat='.number_format($lat, 5, '.', '').'&mlon='.number_format($lng, 5, '.', '').'#map=14/'.number_format($lat, 5, '.', '').'/'.number_format($lng, 5, '.', '');
@endphp

@extends('public.layout')

@section('content')
    <section class="vm-hero" aria-labelledby="site-title">
        <div class="vm-hero-glow" aria-hidden="true"></div>
        <div class="vm-wrap vm-hero-grid">
            <div class="vm-reveal is-in">
                <p class="vm-eyebrow">{{ __('Veille des marchés publics') }}</p>
                <h1 id="site-title">{{ __('La veille des marchés publics, lue sur les sources officielles.') }}</h1>
                <p class="vm-lead">{{ __('Les avis du jour sont préparés pour la revue, puis suivis jusqu’au résultat.') }}</p>
                <div class="vm-hero-actions">
                    <a class="vm-solid" href="{{ route('login') }}">{{ __('Connexion') }}</a>
                    <a class="vm-ghost" href="#contact">{{ __('Nous écrire') }}</a>
                </div>
            </div>
            <div class="vm-sheet vm-reveal is-in" style="--d:120ms" aria-label="{{ __('Exemple de liste d’avis') }}">
                <header>
                    <strong>{{ __('ui.notices') }}</strong>
                    <span>{{ __('Revue de 5 h') }}</span>
                </header>
                <ol>
                    <li>
                        <strong>{{ __('Fourniture de mobilier de bureau') }}</strong>
                        <span>{{ __('Ministère · remise dans 12 jours') }}</span>
                    </li>
                    <li>
                        <strong>{{ __('Travaux de réhabilitation d’un centre de santé') }}</strong>
                        <span>{{ __('Commune · remise dans 6 jours') }}</span>
                    </li>
                    <li>
                        <strong>{{ __('Prestations de gardiennage') }}</strong>
                        <span>{{ __('Établissement public · remise dans 21 jours') }}</span>
                    </li>
                </ol>
            </div>
        </div>
    </section>

    <section class="vm-section" id="produit" aria-labelledby="site-produit">
        <div class="vm-wrap">
            <div class="vm-reveal">
                <p class="vm-kicker" id="site-produit">{{ __('Produit') }}</p>
                <h2>{{ __('Quatre temps, une seule fiche.') }}</h2>
            </div>
            <div class="vm-steps">
                <article class="vm-step vm-reveal" style="--d:40ms">
                    <b>01</b>
                    <h3>{{ __('nav.groups.veille') }}</h3>
                    <p>{{ __('Les annonces publiques arrivent dans une seule liste.') }}</p>
                </article>
                <article class="vm-step vm-reveal" style="--d:100ms">
                    <b>02</b>
                    <h3>{{ __('nav.revue') }}</h3>
                    <p>{{ __('L’édition du ministère est relue avant la revue de 5 h.') }}</p>
                </article>
                <article class="vm-step vm-reveal" style="--d:160ms">
                    <b>03</b>
                    <h3>{{ __('nav.groups.reponse') }}</h3>
                    <p>{{ __('La décision, le coffre et le dossier restent attachés à l’avis.') }}</p>
                </article>
                <article class="vm-step vm-reveal" style="--d:220ms">
                    <b>04</b>
                    <h3>{{ __('nav.groups.suivi') }}</h3>
                    <p>{{ __('Le résultat et l’exécution restent visibles après la remise.') }}</p>
                </article>
            </div>
        </div>
    </section>

    <section class="vm-section vm-sources" id="sources" aria-labelledby="site-sources">
        <div class="vm-wrap">
            <div class="vm-reveal">
                <p class="vm-kicker" id="site-sources">{{ __('Sources') }}</p>
                <h2>{{ __('Lues à heures fixes, heure de Ouagadougou.') }}</h2>
            </div>
            <ul class="vm-chips">
                @foreach (['SECOP', 'DGCMEF', 'ARCOP', 'FASO Marchés', 'UNGM', __('Banque mondiale'), 'BAD', __('Union européenne')] as $i => $source)
                    <li class="vm-reveal" style="--d:{{ $i * 40 }}ms">{{ $source }}</li>
                @endforeach
            </ul>
            <p class="vm-note vm-reveal">{{ __('L’édition du ministère fait foi. La même annonce vue ailleurs reste une seule fiche.') }}</p>
        </div>
    </section>

    <section class="vm-section" id="contact" aria-labelledby="site-contact">
        <div class="vm-wrap">
            <div class="vm-reveal">
                <p class="vm-kicker" id="site-contact">{{ __('Contact') }}</p>
                <h2>{{ __('Écrire à l’équipe.') }}</h2>
                <p class="vm-section-lead">{{ __('Le compte est ouvert par l’équipe. Pour une question ou une demande d’accès, laissez un message.') }}</p>
            </div>

            @if (session('contact_status'))
                <p class="vm-alert vm-alert--ok vm-reveal is-in" role="status">{{ session('contact_status') }}</p>
            @endif

            <div class="vm-contact">
                <form class="vm-form vm-reveal" method="POST" action="{{ route('contact.store') }}" novalidate>
                    @csrf
                    <div class="vm-honeypot" aria-hidden="true">
                        <label for="website">{{ __('Ne pas remplir') }}</label>
                        <input id="website" type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <div class="vm-form-grid">
                        <label class="vm-field">
                            <span>{{ __('Nom') }}</span>
                            <input type="text" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name">
                            @error('name')<em>{{ $message }}</em>@enderror
                        </label>
                        <label class="vm-field">
                            <span>{{ __('Courriel') }}</span>
                            <input type="email" name="email" value="{{ old('email') }}" required maxlength="180" autocomplete="email">
                            @error('email')<em>{{ $message }}</em>@enderror
                        </label>
                    </div>
                    <label class="vm-field">
                        <span>{{ __('Objet') }}</span>
                        <input type="text" name="subject" value="{{ old('subject') }}" required maxlength="160">
                        @error('subject')<em>{{ $message }}</em>@enderror
                    </label>
                    <label class="vm-field">
                        <span>{{ __('Message') }}</span>
                        <textarea name="message" rows="5" required maxlength="4000">{{ old('message') }}</textarea>
                        @error('message')<em>{{ $message }}</em>@enderror
                    </label>
                    <button class="vm-solid" type="submit">{{ __('Envoyer le message') }}</button>
                </form>

                <div class="vm-map-panel vm-reveal" style="--d:120ms">
                    <div class="vm-map">
                        <iframe
                            title="{{ __('Carte : :place', ['place' => $label]) }}"
                            src="{{ $mapEmbed }}"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                        ></iframe>
                    </div>
                    <div class="vm-map-meta">
                        <strong>{{ $label }}</strong>
                        <a href="{{ $mapLink }}" rel="noopener noreferrer" target="_blank">{{ __('Ouvrir la carte') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

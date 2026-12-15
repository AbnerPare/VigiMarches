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

    $steps = [
        [
            'num' => '01',
            'title' => __('nav.groups.veille'),
            'text' => __('Les annonces publiques arrivent dans une seule liste.'),
            'icon' => 'eye',
        ],
        [
            'num' => '02',
            'title' => __('nav.revue'),
            'text' => __('L’édition du ministère est relue avant la revue de 5 h.'),
            'icon' => 'book',
        ],
        [
            'num' => '03',
            'title' => __('nav.groups.reponse'),
            'text' => __('La décision, le coffre et le dossier restent attachés à l’avis.'),
            'icon' => 'folder',
        ],
        [
            'num' => '04',
            'title' => __('nav.groups.suivi'),
            'text' => __('Le résultat et l’exécution restent visibles après la remise.'),
            'icon' => 'chart',
        ],
    ];

    $sources = [
        ['name' => 'SECOP', 'kind' => __('National')],
        ['name' => 'DGCMEF', 'kind' => __('National')],
        ['name' => 'ARCOP', 'kind' => __('National')],
        ['name' => 'FASO Marchés', 'kind' => __('National')],
        ['name' => 'UNGM', 'kind' => __('International')],
        ['name' => __('Banque mondiale'), 'kind' => __('International')],
        ['name' => 'BAD', 'kind' => __('International')],
        ['name' => __('Union européenne'), 'kind' => __('International')],
    ];
@endphp

@extends('public.layout')

@section('content')
    <section class="vm-hero" id="accueil" aria-labelledby="site-title">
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

    <section class="vm-section vm-produit" id="produit" aria-labelledby="site-produit">
        <div class="vm-wrap">
            <div class="vm-section-head vm-reveal">
                <p class="vm-kicker" id="site-produit">{{ __('Produit') }}</p>
                <h2>{{ __('Quatre temps, une seule fiche.') }}</h2>
                <p class="vm-section-lead">{{ __('De la lecture des sources à l’exécution, chaque étape reste sur le même avis.') }}</p>
            </div>
            <div class="vm-steps" role="list">
                @foreach ($steps as $i => $step)
                    <article class="vm-step vm-reveal" style="--d:{{ 40 + $i * 70 }}ms" role="listitem">
                        <div class="vm-step-top">
                            <span class="vm-step-icon" aria-hidden="true">
                                @if ($step['icon'] === 'eye')
                                    <svg viewBox="0 0 24 24" fill="none"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.6"/></svg>
                                @elseif ($step['icon'] === 'book')
                                    <svg viewBox="0 0 24 24" fill="none"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5V5.5Z" stroke="currentColor" stroke-width="1.6"/><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" stroke="currentColor" stroke-width="1.6"/></svg>
                                @elseif ($step['icon'] === 'folder')
                                    <svg viewBox="0 0 24 24" fill="none"><path d="M3 7.5A2.5 2.5 0 0 1 5.5 5H9l2 2h7.5A2.5 2.5 0 0 1 21 9.5v8A2.5 2.5 0 0 1 18.5 20h-13A2.5 2.5 0 0 1 3 17.5v-10Z" stroke="currentColor" stroke-width="1.6"/></svg>
                                @else
                                    <svg viewBox="0 0 24 24" fill="none"><path d="M4 19V10M10 19V5M16 19v-7M22 19H2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                                @endif
                            </span>
                            <b>{{ $step['num'] }}</b>
                        </div>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ $step['text'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="vm-section vm-sources" id="sources" aria-labelledby="site-sources">
        <div class="vm-wrap">
            <div class="vm-section-head vm-reveal">
                <p class="vm-kicker" id="site-sources">{{ __('Sources') }}</p>
                <h2>{{ __('Lues à heures fixes, heure de Ouagadougou.') }}</h2>
                <p class="vm-section-lead">{{ __('Les annonces nationales et internationales sont réunies, puis dédoublonnées.') }}</p>
            </div>
            <ul class="vm-source-grid">
                @foreach ($sources as $i => $source)
                    <li class="vm-source-card vm-reveal" style="--d:{{ $i * 45 }}ms">
                        <span class="vm-source-kind">{{ $source['kind'] }}</span>
                        <strong>{{ $source['name'] }}</strong>
                    </li>
                @endforeach
            </ul>
            <p class="vm-note vm-reveal">{{ __('L’édition du ministère fait foi. La même annonce vue ailleurs reste une seule fiche.') }}</p>
        </div>
    </section>

    <section class="vm-section" id="contact" aria-labelledby="site-contact">
        <div class="vm-wrap">
            <div class="vm-section-head vm-reveal">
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

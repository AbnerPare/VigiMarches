@extends('public.layout')

@section('content')
    <section class="vm-hero" aria-labelledby="site-title">
        <div class="vm-wrap vm-hero-grid">
            <div>
                <h1 id="site-title">{{ __('La veille des marchés publics, lue sur les sources officielles.') }}</h1>
                <p class="vm-lead">{{ __('Les avis du jour sont préparés pour la revue, puis suivis jusqu’au résultat.') }}</p>
                <div class="vm-hero-actions">
                    <a class="vm-solid" href="{{ route('login') }}">{{ __('Connexion') }}</a>
                </div>
            </div>
            <div class="vm-sheet" aria-label="{{ __('Exemple de liste d’avis') }}">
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
            <p class="vm-kicker" id="site-produit">{{ __('Produit') }}</p>
            <h2>{{ __('Quatre temps, une seule fiche.') }}</h2>
            <div class="vm-steps">
                <article class="vm-step">
                    <b>01</b>
                    <h3>{{ __('nav.groups.veille') }}</h3>
                    <p>{{ __('Les annonces publiques arrivent dans une seule liste.') }}</p>
                </article>
                <article class="vm-step">
                    <b>02</b>
                    <h3>{{ __('nav.revue') }}</h3>
                    <p>{{ __('L’édition du ministère est relue avant la revue de 5 h.') }}</p>
                </article>
                <article class="vm-step">
                    <b>03</b>
                    <h3>{{ __('nav.groups.reponse') }}</h3>
                    <p>{{ __('La décision, le coffre et le dossier restent attachés à l’avis.') }}</p>
                </article>
                <article class="vm-step">
                    <b>04</b>
                    <h3>{{ __('nav.groups.suivi') }}</h3>
                    <p>{{ __('Le résultat et l’exécution restent visibles après la remise.') }}</p>
                </article>
            </div>
        </div>
    </section>

    <section class="vm-section vm-sources" id="sources" aria-labelledby="site-sources">
        <div class="vm-wrap">
            <p class="vm-kicker" id="site-sources">{{ __('Sources') }}</p>
            <h2>{{ __('Lues à heures fixes, heure de Ouagadougou.') }}</h2>
            <ul class="vm-chips">
                <li>SECOP</li>
                <li>DGCMEF</li>
                <li>ARCOP</li>
                <li>FASO Marchés</li>
                <li>UNGM</li>
                <li>{{ __('Banque mondiale') }}</li>
                <li>BAD</li>
                <li>{{ __('Union européenne') }}</li>
            </ul>
            <p class="vm-note">{{ __('L’édition du ministère fait foi. La même annonce vue ailleurs reste une seule fiche.') }}</p>
        </div>
    </section>

    <section class="vm-section" id="contact" aria-labelledby="site-contact">
        <div class="vm-wrap vm-access">
            <div>
                <p class="vm-kicker" id="site-contact">{{ __('Contact') }}</p>
                <h2>{{ __('Un lecteur suit. L’équipe décide.') }}</h2>
                <p>{{ __('Le compte est ouvert par l’équipe. La connexion se fait avec le compte qui vous a été remis.') }}</p>
            </div>
            <div class="vm-hero-actions">
                <a class="vm-solid" href="{{ route('login') }}">{{ __('Connexion') }}</a>
            </div>
        </div>
    </section>
@endsection

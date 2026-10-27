{{--
    Fiche d'un élément télécom du client connecté (legacy
    `clt_element_telecom.php` vu depuis un compte client), **en lecture seule
    intégrale** — administrateur client compris, comme les éléments réseau.

    Le modèle est le plus pauvre du parc : un libellé et un statut d'archivage.
    Ni adresse IP, ni caractéristiques, ni champ chiffré — ces colonnes n'existent
    pas sur `elements_telecom` et ne sont donc pas affichées.

    Le bloc « Demandes d'intervention » n'existait pas sur l'écran legacy, mais la
    relation polymorphique `elementable` existe bien côté modèle depuis la Phase 7
    et le formulaire de demande du portail propose déjà les éléments télécom : la
    donnée est réelle, l'afficher n'est pas une régression (écart documenté au
    Lot 3).

    Variables attendues : `$client`, `$elementTelecom`, `$demandesInterventions`.
--}}
@extends('layouts.espace-client', [
    'title' => 'Élément télécom '.($elementTelecom->libelle ?: '#'.$elementTelecom->id),
    'titlePage' => $elementTelecom->libelle ?: 'Élément télécom sans libellé',
])

@section('context-zone')
    <div class="btn-group" role="group">
        <a href="{!! route('espace-client.demandes-interventions.create', [
            'elementable_type' => \App\Models\ElementTelecom::class,
            'elementable_id' => $elementTelecom->id,
        ]) !!}" class="btn btn-primary">
            <i class="fa-light fa-plus"></i> Nouvelle demande d’intervention
        </a>
        <x-btn-back-list :url="route('espace-client.elements-telecom.list', session('espace-client-elements-telecom-qs', []))" />
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h2 class="card-title h5 mb-0"><i class="fa-light fa-phone-office"></i> Identification</h2>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <dl class="mb-0">
                        <dt>Libellé</dt>
                        <dd class="mb-0">{{ $elementTelecom->libelle ?: '—' }}</dd>
                    </dl>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <dl class="mb-0">
                        <dt>Statut</dt>
                        <dd class="mb-0">
                            @if ($elementTelecom->actif)
                                <span class="badge text-bg-success">Actif</span>
                            @else
                                <span class="badge text-bg-light text-body-secondary">Archivé</span>
                            @endif
                        </dd>
                    </dl>
                </div><!-- .col-* -->
            </div><!-- .row -->
        </div><!-- .card-body -->
    </div><!-- .card -->

    @include('espace-client.partials.demandes-interventions-liees')
@endsection

@extends('layouts.admin', [
    'title' => 'Envoyer la fiche d’intervention par e-mail',
    'titlePage' => 'Envoi par e-mail de la fiche d’intervention',
    'titlePageComplement' =>
        e($client->raison_sociale) .
        ' — demande n° ' .
        $demande->numero_ticket_client .
        ($intervention !== null ? ', compte-rendu n° ' . $intervention->numero_sequence : ''),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <a href="{!! $intervention !== null
            ? route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention])
            : route('admin.clients.demandes-interventions.edit', [$client, $demande]) !!}"
            class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour à la fiche
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ $intervention !== null
        ? route('admin.clients.demandes-interventions.interventions.envoi-mail.send', [$client, $demande, $intervention])
        : route('admin.clients.demandes-interventions.envoi-mail.send', [$client, $demande]) }}"
        method="POST" accept-charset="UTF-8" novalidate>
        @csrf

        <div class="card card-outline card-primary">
            <div class="card-header">
                <h2 class="card-title h5 mb-0">
                    <i class="fa-light fa-envelope"></i> Message
                </h2>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Expéditeur</label>
                            <input type="text" class="form-control-plaintext"
                                value="{{ $expediteur?->name }} &lt;{{ $expediteur?->email }}&gt;" readonly />
                            <div class="form-text">
                                Le message part de l’adresse de l’application ; votre adresse est utilisée en
                                « répondre à ».
                            </div>
                        </div>
                    </div><!-- .col-* -->
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label d-block">Copie</label>
                            <div class="form-check form-switch">
                                <input type="checkbox" name="copie_expediteur" id="copie_expediteur" value="1"
                                    class="form-check-input" @checked(old('copie_expediteur')) />
                                <label for="copie_expediteur" class="form-check-label">
                                    M’envoyer une copie cachée
                                </label>
                            </div>
                        </div>
                    </div><!-- .col-* -->
                </div><!-- .row -->

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="destinataires_utilisateurs" class="form-label">
                                Destinataires de l’annuaire du client
                            </label>
                            <select name="destinataires_utilisateurs[]" id="destinataires_utilisateurs" multiple
                                size="8" class="form-select">
                                @foreach ($destinatairesProposes as $utilisateur)
                                    @php
                                        $entree = trim($utilisateur->prenom . ' ' . mb_strtoupper((string) $utilisateur->nom)) . ' <' . $utilisateur->email . '>';
                                    @endphp
                                    <option value="{{ $entree }}" @selected(in_array($entree, (array) old('destinataires_utilisateurs', []), true))>
                                        {{ mb_strtoupper((string) $utilisateur->nom) }} {{ $utilisateur->prenom }} —
                                        {{ $utilisateur->email }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">
                                Utilisateurs actifs du client dont l’adresse e-mail est renseignée. Sélection
                                multiple possible.
                            </div>
                        </div>
                    </div><!-- .col-* -->
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="destinataires" class="form-label">Autres destinataires</label>
                            <textarea name="destinataires" id="destinataires" rows="4" class="form-control @error('destinataires') is-invalid @enderror">{{ old('destinataires') }}</textarea>
                            @error('destinataires')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                Séparateur : virgule (,) et/ou point-virgule (;). Syntaxe acceptée :
                                Prénom Nom &lt;adresse e-mail&gt;
                            </div>
                        </div>
                    </div><!-- .col-* -->
                </div><!-- .row -->

                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="objet" class="form-label">
                                Objet <x-required-field-marker />
                            </label>
                            <input type="text" name="objet" id="objet" maxlength="250" required
                                value="{{ old('objet', $objetParDefaut) }}"
                                class="form-control @error('objet') is-invalid @enderror" />
                            @error('objet')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div><!-- .col-* -->
                </div><!-- .row -->

                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="message" class="form-label">
                                Message <x-required-field-marker />
                            </label>
                            <textarea name="message" id="message" rows="10" required
                                class="form-control @error('message') is-invalid @enderror">{{ old('message', $messageParDefaut) }}</textarea>
                            @error('message')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                Texte pré-rempli par le réglage « Message du mail d’envoi de la fiche d’intervention »
                                (Paramètres › Gestion de parc).
                            </div>
                        </div>
                    </div><!-- .col-* -->
                </div><!-- .row -->
            </div><!-- .card-body -->
        </div><!-- .card -->

        <div class="card card-outline card-primary mt-3">
            <div class="card-header">
                <h2 class="card-title h5 mb-0">
                    <i class="fa-light fa-paperclip"></i> Pièces jointes
                </h2>
            </div>
            <div class="card-body">
                <p class="mb-2">
                    <i class="fa-light fa-file-pdf"></i>
                    <a href="{!! $intervention !== null
                        ? route('admin.clients.demandes-interventions.interventions.fiche.pdf', [$client, $demande, $intervention])
                        : route('admin.clients.demandes-interventions.fiche.pdf', [$client, $demande]) !!}"
                        target="_blank" rel="noopener">{{ $nomFichierPdf }}</a>
                    <span class="text-body-secondary">— toujours joint au message.</span>
                </p>

                @forelse ($fichiersJoignables as $fichier)
                    <div class="form-check">
                        <input type="checkbox" name="fichiers[]" id="fichier-{{ $fichier->id }}"
                            value="{{ $fichier->id }}" class="form-check-input"
                            @checked(old('fichiers') === null || in_array((string) $fichier->id, (array) old('fichiers', []), true)) />
                        <label for="fichier-{{ $fichier->id }}" class="form-check-label">
                            {{ $fichier->file_name }}
                            @if ($fichier->getCustomProperty('titre'))
                                <span class="text-body-secondary">({{ $fichier->getCustomProperty('titre') }})</span>
                            @endif
                            <span class="text-body-secondary">— {{ $fichier->human_readable_size }}</span>
                        </label>
                    </div>
                @empty
                    <p class="text-body-secondary mb-0">
                        Aucun fichier joint aux comptes-rendus concernés.
                    </p>
                @endforelse
            </div><!-- .card-body -->
        </div><!-- .card -->

        <div class="card mt-3">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div class="btn-group me-auto" role="group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-light fa-paper-plane"></i> Envoyer
                    </button>
                    <a href="{!! $intervention !== null
                        ? route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention])
                        : route('admin.clients.demandes-interventions.edit', [$client, $demande]) !!}"
                        class="btn btn-outline-secondary">Annuler</a>
                </div>
                <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
            </div><!-- .card-body -->
        </div><!-- .card -->
    </form>
@endsection

@extends('layouts.admin', [
    'title' => 'Export mensuel des contrats de maintenance',
    'titlePage' => 'Export mensuel des contrats de maintenance',
    'titlePageComplement' => 'Tous clients confondus',
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <a href="{!! route('admin.clients.list') !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour aux clients
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.export-mensuel-contrats-maintenance.generer') }}" method="GET"
        accept-charset="UTF-8">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h2 class="card-title h5 mb-0">Critère de l’export</h2>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="mois" class="form-label">Mois</label>
                            <input type="month" name="mois" id="mois"
                                value="{{ old('mois', now()->subMonth()->format('Y-m')) }}" class="form-control"
                                required />
                            @error('mois')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div><!-- .col-* -->
                </div><!-- .row -->

                <p class="text-body-secondary mb-0">
                    L’export reprend tous les contrats de maintenance encore en cours au mois demandé, avec
                    l’échéance de facturation, le solde à reporter, les alertes de dépassement d’excédent et de
                    renouvellement, et la valorisation du surplus horaire.
                    Les soldes sont lus tels qu’ils ont déjà été calculés : générer l’export ne recalcule rien.
                    Un contrat dont le mois n’a pas encore été calculé reste dans le fichier, avec la mention
                    « Non calculé ».
                </p>
            </div><!-- .card-body -->
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-light fa-file-excel"></i> Générer l’export
                </button>
            </div>
        </div><!-- .card -->
    </form>
@endsection

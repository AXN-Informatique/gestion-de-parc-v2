@extends('layouts.admin', [
    'title' => 'Export des heures d’intervention',
    'titlePage' => 'Export des heures d’intervention',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <a href="{!! route('admin.clients.contrats-maintenance.list', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour aux contrats
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.contrats-maintenance.export-heures.export', $client) }}" method="GET"
        accept-charset="UTF-8">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h2 class="card-title h5 mb-0">Critères de l’export</h2>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="contrat_maintenance_id" class="form-label">Contrat de maintenance</label>
                            <select name="contrat_maintenance_id" id="contrat_maintenance_id" class="form-select">
                                <option value="">Tous</option>
                                <option value="hors-contrat" @selected(old('contrat_maintenance_id') === 'hors-contrat')>
                                    Hors contrat
                                </option>
                                @foreach ($contratsMaintenance as $contratMaintenance)
                                    <option value="{{ $contratMaintenance->id }}" @selected(old('contrat_maintenance_id') == $contratMaintenance->id)>
                                        {{ $contratMaintenance->numero_contrat }}
                                        @if ($contratMaintenance->intitule)
                                            — {{ $contratMaintenance->intitule }}
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div><!-- .col-* -->
                </div><!-- .row -->

                <div class="row">
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="date_demande_du" class="form-label">Demandes à partir du</label>
                            <input type="date" name="date_demande_du" id="date_demande_du"
                                value="{{ old('date_demande_du') }}" class="form-control" />
                        </div>
                    </div><!-- .col-* -->
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="date_demande_au" class="form-label">Demandes jusqu’au</label>
                            <input type="date" name="date_demande_au" id="date_demande_au"
                                value="{{ old('date_demande_au') }}" class="form-control" />
                        </div>
                    </div><!-- .col-* -->
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="date_intervention_du" class="form-label">Interventions à partir du</label>
                            <input type="date" name="date_intervention_du" id="date_intervention_du"
                                value="{{ old('date_intervention_du') }}" class="form-control" />
                        </div>
                    </div><!-- .col-* -->
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="date_intervention_au" class="form-label">Interventions jusqu’au</label>
                            <input type="date" name="date_intervention_au" id="date_intervention_au"
                                value="{{ old('date_intervention_au') }}" class="form-control" />
                        </div>
                    </div><!-- .col-* -->
                </div><!-- .row -->

                <p class="text-body-secondary mb-0">
                    Sans critère, l’export reprend l’ensemble des comptes-rendus d’intervention du client.
                    Une ligne par compte-rendu, temps agrégés sur tous les intervenants qui y ont saisi du temps.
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

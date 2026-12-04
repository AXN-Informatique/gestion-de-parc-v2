@extends('layouts.admin', [
    'title' => 'Exports',
    'titlePage' => 'Exports',
    'titlePageComplement' => 'Fichiers Excel de la gestion de parc',
])

@section('content')
    <div class="ex-page" id="ex-page"
        data-url-heures-client="{{ $urlHeuresClient }}"
        data-url-contrats-client="{{ $urlContratsClient }}"
        data-client-preselectionne="{{ $clientPreselectionneId }}">

        <div class="card ex-card">
            <div class="card-header">
                <h2 class="card-title h6 mb-0" id="ex-titre">Exports disponibles</h2>
                <span class="text-body-secondary small">
                    Format .xlsx : en-tête en gras, première ligne figée, filtre automatique, dates au format date
                </span>
            </div>

            <table class="table ex-table mb-0" aria-labelledby="ex-titre">
                <thead>
                    <tr>
                        <th scope="col" class="ex-cell-first">Export</th>
                        <th scope="col" class="ex-col-scope">Périmètre</th>
                        <th scope="col" class="ex-col-poids">Durée</th>
                        <th scope="col" class="ex-col-params">Paramètres</th>
                        <th scope="col" class="ex-cell-last"><span class="visually-hidden">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($entrees as $entree)
                        @if ($loop->first || $entree['groupe'] !== $entrees[$loop->index - 1]['groupe'])
                            <tr class="ex-groupe">
                                <th colspan="5" scope="colgroup" class="ex-cell-first">
                                    {{ $entree['groupe'] }}
                                    @if ($entree['groupe'] === \App\Services\Exports\CatalogueExports::GROUPE_FIN_DE_MOIS)
                                        <small>à produire chaque début de mois</small>
                                    @endif
                                </th>
                            </tr>
                        @endif

                        @include('admin.exports.partials.ligne', ['entree' => $entree])
                        @include('admin.exports.partials.detail', ['entree' => $entree])
                    @endforeach
                </tbody>
            </table>
            <div class="ex-footer">
                <span>{{ count($entrees) }} exports · réservés aux comptes ayant le droit « manage clients »</span>
                <span>Les exports lourds se téléchargent directement : l’onglet doit rester ouvert</span>
            </div>
        </div>
    </div>

    <div class="visually-hidden" role="status" aria-live="polite" id="ex-live"></div>
@endsection

@push('scripts')
    <script src="{!! mix('assets/js/admin/exports.js') !!}"></script>
@endpush

{{--
    Suivi du solde d'un contrat de maintenance, colonne de droite de sa fiche de
    modification : jauge du mois le plus récent, graphique mois par mois, six
    derniers mois, et historique complet dans une modale.

    Lecture seule : les lignes de historiques_solde_contrat_maintenance sont
    écrites par CalculSyntheseContratMaintenance, déclenché uniquement par le
    bouton « Recalculer le solde » (à la différence du legacy, qui réécrivait
    tout l'historique à chaque consultation d'un PDF de suivi).

    Attend : $client, $contratMaintenance, $historiquesSolde (trié du mois le
    plus récent au plus ancien : le premier élément porte le solde actuel).
--}}
@php
    $dernierMois = $historiquesSolde->first();
    $soldeDebutDernierMois = (int) $dernierMois?->solde_debut_minutes;
    $soldeRestant = (int) $dernierMois?->a_reporter_minutes;
    $enDepassement = $dernierMois !== null && $soldeRestant < 0;
    // 0 si le budget du mois est nul ou négatif : pas de division par une base négative.
    $pourcentageConsomme = ($dernierMois && $soldeDebutDernierMois > 0)
        ? (int) min(100, max(0, round(($soldeDebutDernierMois - $soldeRestant) / $soldeDebutDernierMois * 100)))
        : 0;

    // Graphique : du plus ancien au plus récent. Barre claire = disponible en
    // début de mois, barre pleine = part reportée au mois suivant.
    $moisChronologiques = $historiquesSolde->reverse()->values();
    $graphLargeur = 420;
    $graphHauteur = 120;
    $graphAxe = 102;
    $graphMax = max(1, (int) $moisChronologiques->max(fn ($historique): int => max(
        (int) $historique->solde_debut_minutes,
        (int) $historique->a_reporter_minutes,
    )));
    $graphPas = $graphLargeur / max(1, $moisChronologiques->count());
    $graphBarre = max(2, $graphPas * .62);
    $graphY = fn (int $minutes): float => round($graphAxe * (1 - max(0, $minutes) / $graphMax), 2);
@endphp

<section class="card" id="suivi-solde" aria-labelledby="titre-suivi-solde">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h2 class="card-title h5 mb-0" id="titre-suivi-solde">
            <i class="fa-light fa-chart-line" aria-hidden="true"></i> Suivi du solde
        </h2>
        @can('update', $contratMaintenance)
            {{-- Rattaché au formulaire #recalculer-solde de edit.blade.php. --}}
            <button type="submit" form="recalculer-solde" class="btn btn-outline-primary btn-sm">
                <i class="fa-light fa-arrows-rotate" aria-hidden="true"></i> Recalculer le solde
            </button>
        @endcan
    </div>

    <div class="card-body">
        <div data-jauge>
            @if ($dernierMois)
                <div class="d-flex align-items-baseline gap-2 flex-wrap">
                    <span @class(['contrat-solde__chiffre', 'text-danger' => $enDepassement])>
                        {{ duree_heures_minutes($soldeRestant) }}
                    </span>
                    <span class="text-body-secondary">{{ $enDepassement ? 'de dépassement' : 'restant' }}</span>
                </div>
                <div class="small text-body-secondary mb-2">
                    sur {{ duree_heures_minutes($soldeDebutDernierMois) }} disponibles en {{ $dernierMois->mois->translatedFormat('F Y') }}
                    · {{ $pourcentageConsomme }} % consommé
                    @if ($enDepassement)
                        <span class="text-danger">— dépassement de {{ duree_heures_minutes(abs($soldeRestant)) }}</span>
                    @endif
                </div>
                <div class="progress" style="height: .5rem;" role="progressbar"
                    aria-label="Solde consommé" aria-valuenow="{{ $pourcentageConsomme }}" aria-valuemin="0" aria-valuemax="100">
                    <div @class([
                        'progress-bar',
                        'bg-danger' => $enDepassement,
                        'bg-warning' => ! $enDepassement && $pourcentageConsomme >= 90,
                        'bg-primary' => ! $enDepassement && $pourcentageConsomme < 90,
                    ]) style="width: {{ $pourcentageConsomme }}%"></div>
                </div>
            @else
                <p class="text-body-secondary mb-0">
                    Aucun mois calculé pour l’instant — utilisez « Recalculer le solde » pour générer le suivi.
                </p>
            @endif
        </div><!-- [data-jauge] -->

        @if ($moisChronologiques->count() > 1)
            <figure class="mt-4 mb-0">
                <svg class="contrat-solde__graphique" viewBox="0 -6 {{ $graphLargeur }} {{ $graphHauteur + 6 }}"
                    role="img" aria-labelledby="titre-graphique-solde">
                    <title id="titre-graphique-solde">
                        Solde disponible et reporté, mois par mois, de {{ $moisChronologiques->first()->mois->format('m/Y') }}
                        à {{ $moisChronologiques->last()->mois->format('m/Y') }}
                    </title>
                    @foreach ($moisChronologiques as $index => $historique)
                        @php
                            $x = round($index * $graphPas + ($graphPas - $graphBarre) / 2, 2);
                            $debut = (int) $historique->solde_debut_minutes;
                            $report = (int) $historique->a_reporter_minutes;
                        @endphp
                        <g>
                            <title>{{ $historique->mois->format('m/Y') }} — disponible {{ duree_heures_minutes($debut) }}, à reporter {{ duree_heures_minutes($report) }}</title>
                            <rect class="barre-dispo" x="{{ $x }}" y="{{ $graphY($debut) }}" width="{{ $graphBarre }}"
                                height="{{ round($graphAxe - $graphY($debut), 2) }}" rx="1.5" />
                            @if ($report < 0)
                                <rect class="barre-negatif" x="{{ $x }}" y="{{ $graphAxe - 4 }}" width="{{ $graphBarre }}" height="4" rx="1" />
                            @else
                                <rect class="barre-report" x="{{ $x }}" y="{{ $graphY($report) }}" width="{{ $graphBarre }}"
                                    height="{{ round($graphAxe - $graphY($report), 2) }}" rx="1.5" />
                            @endif
                        </g>
                        @if ($index === 0 || $historique->mois->month === 1)
                            <text x="{{ round($x + $graphBarre / 2, 2) }}" y="{{ $graphHauteur }}" text-anchor="middle">{{ $historique->mois->format('Y') }}</text>
                        @endif
                    @endforeach
                    <line class="axe" x1="0" x2="{{ $graphLargeur }}" y1="{{ $graphAxe }}" y2="{{ $graphAxe }}" />
                </svg>
                <figcaption class="contrat-solde__legende mt-1">
                    <span><i class="legende-dispo" aria-hidden="true"></i>Disponible en début de mois</span>
                    <span><i class="legende-report" aria-hidden="true"></i>Reporté au mois suivant</span>
                </figcaption>
            </figure>
        @endif

        @if ($historiquesSolde->isNotEmpty())
            <h3 class="h6 mt-4 mb-1">Derniers mois <span class="visually-hidden">: temps reporté au mois suivant</span></h3>
            <ul class="contrat-solde__mois">
                @foreach ($historiquesSolde->take(6) as $historique)
                    @php
                        $debut = (int) $historique->solde_debut_minutes;
                        $report = (int) $historique->a_reporter_minutes;
                        $partReportee = $debut > 0 ? (int) min(100, max(0, round($report / $debut * 100))) : 0;
                    @endphp
                    <li>
                        <span>{{ $historique->mois->format('m/Y') }}</span>
                        <span class="contrat-solde__mini-jauge" title="{{ $partReportee }} % du disponible reporté"><span style="width: {{ $partReportee }}%"></span></span>
                        <span @class(['contrat-solde__valeur', 'text-danger' => $report < 0])>{{ duree_heures_minutes($report) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div><!-- .card-body -->

    @if ($historiquesSolde->isNotEmpty())
        <div class="card-footer bg-transparent">
            <button type="button" class="btn btn-link px-0" data-bs-toggle="modal" data-bs-target="#historique-solde-modale">
                <i class="fa-light fa-list" aria-hidden="true"></i>
                Historique complet ({{ $historiquesSolde->count() }} mois)
            </button>
        </div>
    @endif
</section>

@if ($historiquesSolde->isNotEmpty())
    <div class="modal fade" id="historique-solde-modale" tabindex="-1" aria-labelledby="titre-historique-solde" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="titre-historique-solde">Historique mensuel du solde</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body p-0">
                    @include('admin.clients.contrats-maintenance.partials.historique-solde')
                </div>
            </div>
        </div>
    </div>
@endif

{{-- Aperçu déroulant des contrats de maintenance actifs d'un client (fiche client,
     onglet Support). Même accordéon que l'aperçu des demandes : une seule ligne
     ouverte à la fois (setup/accordeon-demandes.js). Seuls les contrats couvrant la
     date du jour sont listés ; la liste complète est derrière le lien du pied.
     Données : ClientsController::edit() — contratsMaintenanceActifs. --}}
<div class="collapse w-100" id="apercu-contrats-maintenance">
    <div class="apercu-di">
        <p class="apercu-di__synthese">
            <span><strong>{{ $contratsMaintenanceActifs->count() }}</strong> actif(s)</span>
            <span><strong>{{ duree_heures_minutes($contratsMaintenanceActifs->sum('duree_forfait_minutes')) }}</strong> de forfait mensuel cumulé</span>
            <span class="apercu-di__aide" aria-hidden="true"><kbd>↑</kbd> <kbd>↓</kbd> parcourir · <kbd>Entrée</kbd> déplier · <kbd>Échap</kbd> replier</span>
        </p>

        @if ($contratsMaintenanceActifs->isEmpty())
            <p class="text-body-secondary mb-0">Aucun contrat actif à ce jour.</p>
        @else
            <ul class="di-list" data-accordeon-demandes aria-label="{{ $contratsMaintenanceActifs->count() }} contrats de maintenance actifs">
                @foreach ($contratsMaintenanceActifs as $contrat)
                    @php
                        $joursRestants = (int) now()->startOfDay()->diffInDays($contrat->date_fin->startOfDay(), false);
                        $urgence = $joursRestants <= 30 ? 'red' : ($joursRestants <= 90 ? 'orange' : null);
                        $meta = array_filter([$contrat->type?->libelle, $contrat->periodicite?->libelle]);
                    @endphp
                    <li class="di">
                        <button type="button" class="di__row" id="di-row-cm-{{ $contrat->id }}"
                            aria-expanded="false" aria-controls="di-panel-cm-{{ $contrat->id }}">
                            <span class="di__type" title="Contrat de maintenance">
                                <i class="fa-light fa-file-contract" aria-hidden="true"></i>
                                <span class="visually-hidden">Contrat de maintenance</span>
                            </span>
                            <span class="di__main">
                                <span class="di__titre">{{ $contrat->numero_contrat }}{{ filled($contrat->intitule) ? ' — '.$contrat->intitule : '' }}</span>
                                <span class="di__meta">{{ implode(' · ', $meta) ?: '—' }}</span>
                            </span>
                            <span class="di__etat-age">
                                @if ($contrat->etat)
                                    <span class="status-dot">{{ $contrat->etat->libelle }}</span>
                                @endif
                                <span @class(['di__age', 'di__age--'.$urgence => $urgence]) title="Fin le {{ $contrat->date_fin->format('d/m/Y') }}">
                                    @if ($urgence)<i class="fa-light fa-clock" aria-hidden="true"></i>@endif
                                    {{ $joursRestants > 0 ? 'fin dans '.$joursRestants.' j' : 'fin aujourd’hui' }}
                                    @if ($urgence)<span class="visually-hidden">({{ $urgence === 'red' ? 'échéance proche' : 'à surveiller' }})</span>@endif
                                </span>
                            </span>
                            <i class="fa-light fa-chevron-down di__chevron" aria-hidden="true"></i>
                        </button>

                        <div class="di__panel" id="di-panel-cm-{{ $contrat->id }}" role="region" aria-labelledby="di-row-cm-{{ $contrat->id }}" hidden>
                            <div class="di__panel-inner">
                                <div class="di__body">
                                    <section class="di-zone" aria-label="Contrat">
                                        <h3 class="di-zone__h"><i class="fa-light fa-circle-info" aria-hidden="true"></i>Contrat</h3>
                                        <dl class="di-ctx">
                                            <div><dt>Type</dt><dd>{{ $contrat->type?->libelle ?? '—' }}</dd></div>
                                            <div><dt>Périodicité</dt><dd>{{ $contrat->periodicite?->libelle ?? '—' }}</dd></div>
                                            <div><dt>Paiement</dt><dd>{{ $contrat->paiement?->libelle ?? '—' }}</dd></div>
                                            <div><dt>Sites couverts</dt><dd>{{ $contrat->sites_count }}</dd></div>
                                        </dl>
                                    </section>

                                    <section class="di-zone" aria-label="Période et forfait">
                                        <h3 class="di-zone__h"><i class="fa-light fa-calendar" aria-hidden="true"></i>Période et forfait</h3>
                                        <dl class="di-suivi__faits">
                                            <div><dt>Début</dt><dd>{{ $contrat->date_debut->format('d/m/Y') }}</dd></div>
                                            <div><dt>Fin</dt><dd>{{ $contrat->date_fin->format('d/m/Y') }}</dd></div>
                                            <div><dt>Forfait mensuel</dt><dd class="is-total">{{ duree_heures_minutes($contrat->duree_forfait_minutes) }}</dd></div>
                                        </dl>
                                    </section>

                                    <section class="di-zone" aria-label="Actions">
                                        <h3 class="di-zone__h"><i class="fa-light fa-flag-checkered" aria-hidden="true"></i>Suivi</h3>
                                        <div class="di__actions">
                                            <a class="btn btn-primary" href="{{ route('admin.clients.contrats-maintenance.edit', [$client, $contrat]) }}">
                                                Ouvrir le contrat<i class="fa-light fa-arrow-right ms-2" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </section>
                                </div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="apercu-di__pied">
            <span>{{ $contratsMaintenanceActifs->count() }} actif(s) sur {{ $nombreContratsMaintenance }}</span>
            <a href="{{ route('admin.clients.contrats-maintenance.list', $client) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-light fa-list" aria-hidden="true"></i> Voir tous les contrats
            </a>
        </div>
    </div>
</div>

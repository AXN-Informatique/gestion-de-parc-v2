{{-- Aperçu déroulant des dernières demandes d'un client (fiche client, onglet
     Support). Accordéon : une seule demande ouverte à la fois, ↑/↓/Début/Fin pour
     parcourir, Entrée pour déplier, Échap pour replier (setup/accordeon-demandes.js).
     Données : ClientsController::edit() — dernieresDemandesInterventions et synthèse. --}}
@php
    use App\Services\DemandesInterventions\PresentationDemande as Presentation;

    $premiereCloseVue = false;
@endphp
<div class="collapse w-100" id="apercu-demandes-interventions">
    <div class="apercu-di">
        <p class="apercu-di__synthese">
            <span><strong>{{ $nombreDemandesInterventionsEnCours }}</strong> en cours</span>
            <span><strong>{{ $nombreDemandesInterventions - $nombreDemandesInterventionsEnCours }}</strong> terminée(s)</span>
            <span><strong>{{ duree_heures_minutes($tempsTotalDemandesInterventions) }}</strong> passées au total</span>
            <span class="apercu-di__aide" aria-hidden="true"><kbd>↑</kbd> <kbd>↓</kbd> parcourir · <kbd>Entrée</kbd> déplier · <kbd>Échap</kbd> replier</span>
        </p>

        <ul class="di-list" data-accordeon-demandes aria-label="{{ $dernieresDemandesInterventions->count() }} dernières demandes d’intervention">
            @foreach ($dernieresDemandesInterventions as $demande)
                @php
                    $etat = Presentation::etat($demande->etat);
                    $type = Presentation::typeMateriel($demande->elementable);
                    $urgence = Presentation::urgence($demande);
                    $validation = Presentation::validation($demande);
                    $materiel = $demande->elementable ? ($demande->elementable->nom ?? $demande->elementable->libelle ?? null) : null;
                    $premiereClose = $etat['clos'] && ! $premiereCloseVue;
                    $premiereCloseVue = $premiereCloseVue || $etat['clos'];
                    $lieu = $demande->lieu_intervention;
                    $comptesRendus = $demande->interventions;
                    $resteCr = $demande->interventions_count - $comptesRendus->count();
                    $meta = array_filter([
                        $demande->numero_ticket_client ? '#'.$demande->numero_ticket_client : null,
                        $materiel ?? $demande->service?->nom,
                    ]);
                    $ageTitre = 'Demandée le '.($demande->date_demande?->format('d/m/Y') ?? '—');
                @endphp
                <li @class(['di', 'di--closed' => $etat['clos'], 'di--first-closed' => $premiereClose])>
                    <button type="button" class="di__row" id="di-row-{{ $demande->id }}"
                        aria-expanded="false" aria-controls="di-panel-{{ $demande->id }}">
                        @if ($type)
                            <span class="di__type" title="{{ $type['libelle'] }}">
                                <i class="fa-light fa-{{ $type['icone'] }}" aria-hidden="true"></i>
                                <span class="visually-hidden">{{ $type['libelle'] }}</span>
                            </span>
                        @else
                            <span class="di__type di__type--aucun" title="Sans matériel">
                                <i class="fa-light fa-minus" aria-hidden="true"></i>
                                <span class="visually-hidden">Sans matériel</span>
                            </span>
                        @endif
                        <span class="di__main">
                            <span class="di__titre">{{ $demande->titre ?: 'Sans titre' }}</span>
                            <span class="di__meta">{{ implode(' · ', $meta) ?: '—' }}</span>
                        </span>
                        <span class="di__etat-age">
                            <span class="etat {{ $etat['classe'] }}" title="{{ $etat['libelle'] }}">
                                <i class="fa-light fa-{{ $etat['icone'] }}" aria-hidden="true"></i>
                                <span class="etat__long" aria-hidden="true">{{ $etat['court'] }}</span>
                                <span class="etat__mini" aria-hidden="true">{{ $etat['mini'] }}</span>
                                <span class="visually-hidden">État : {{ $etat['libelle'] }}</span>
                            </span>
                            <span @class(['di__age', 'di__age--'.$urgence => $urgence]) title="{{ $ageTitre }}">
                                @if ($urgence)<i class="fa-light fa-clock" aria-hidden="true"></i>@endif
                                il y a {{ $demande->ageCourt() }}
                                @if ($urgence)<span class="visually-hidden">({{ $urgence === 'red' ? 'en retard' : 'à surveiller' }})</span>@endif
                            </span>
                        </span>
                        <i class="fa-light fa-chevron-down di__chevron" aria-hidden="true"></i>
                    </button>

                    <div class="di__panel" id="di-panel-{{ $demande->id }}" role="region" aria-labelledby="di-row-{{ $demande->id }}" hidden>
                        <div class="di__panel-inner">
                            <div class="di__body">
                                <section class="di-zone" aria-label="Contexte">
                                    <h3 class="di-zone__h"><i class="fa-light fa-circle-info" aria-hidden="true"></i>Contexte</h3>
                                    @if (filled($demande->description))
                                        <p class="di__desc">{{ \Illuminate\Support\Str::limit(strip_tags($demande->description), 420) }}</p>
                                    @endif
                                    <dl class="di-ctx">
                                        <div>
                                            <dt>Matériel</dt>
                                            <dd>{{ $materiel ?? '' }}@unless ($materiel)<span class="text-body-secondary">Aucun</span>@endunless
                                                @if ($type)<span class="sub">{{ $type['libelle'] }}</span>@endif</dd>
                                        </div>
                                        <div>
                                            <dt>Demandeur</dt>
                                            <dd>{{ $demande->nom_demandeur ?: '—' }}@if ($demande->service)<span class="sub">{{ $demande->service->nom }}</span>@endif</dd>
                                        </div>
                                        <div>
                                            <dt>Site</dt>
                                            <dd>{{ $demande->site_geographique ?: '—' }}@if ($lieu)<span class="sub">{{ $lieu }}</span>@endif</dd>
                                        </div>
                                        <div>
                                            <dt>Affaire</dt>
                                            <dd>{{ $demande->numero_affaire ?: '' }}@unless ($demande->numero_affaire)<span class="text-body-secondary">Aucune</span>@endunless</dd>
                                        </div>
                                    </dl>
                                </section>

                                <section class="di-zone" aria-label="Comptes-rendus">
                                    <h3 class="di-zone__h">
                                        <i class="fa-light fa-list-check" aria-hidden="true"></i>Comptes-rendus
                                        @if ($demande->interventions_count)<small>{{ $demande->interventions_count }}</small>@endif
                                    </h3>
                                    @forelse ($comptesRendus as $cr)
                                        @if ($loop->first)<ol class="di-cr-list">@endif
                                        <li class="di-cr">
                                            <span class="di-cr__date">{{ $cr->date_realisation?->format('d/m') ?? '—' }}</span>
                                            <span class="di-cr__qui">
                                                @if ($cr->sujet)<span class="di-cr__sujet">{{ $cr->sujet }}</span>@endif
                                                {{ $cr->intervenants->map(fn ($ligne) => $ligne->intervenant?->name)->filter()->unique()->implode(', ') ?: 'Intervenant non repris' }}
                                            </span>
                                            <span class="di-cr__duree">{{ duree_heures_minutes($cr->dureeTotaleMinutes()) }}</span>
                                            @if (filled($cr->compte_rendu))
                                                <span class="di-cr__texte" title="{{ \Illuminate\Support\Str::limit(strip_tags($cr->compte_rendu), 300) }}">{{ strip_tags($cr->compte_rendu) }}</span>
                                            @endif
                                        </li>
                                        @if ($loop->last)</ol>@endif
                                    @empty
                                        <p class="di-cr-vide">Aucun compte-rendu pour l’instant.</p>
                                    @endforelse
                                    @if ($resteCr > 0)
                                        <a class="di-cr-plus" href="{{ route('admin.clients.demandes-interventions.edit', [$client, $demande]) }}">
                                            + {{ $resteCr }} {{ $resteCr > 1 ? 'autres comptes-rendus' : 'autre compte-rendu' }}
                                        </a>
                                    @endif
                                </section>

                                <section class="di-zone" aria-label="Suivi">
                                    <h3 class="di-zone__h"><i class="fa-light fa-flag-checkered" aria-hidden="true"></i>Suivi</h3>
                                    <div class="di-suivi">
                                        <dl class="di-suivi__faits">
                                            <div>
                                                <dt>Temps passé</dt>
                                                <dd class="is-total">{{ $demande->duree_totale_minutes ? duree_heures_minutes($demande->duree_totale_minutes) : '—' }}</dd>
                                            </div>
                                            <div>
                                                <dt>Validation client</dt>
                                                <dd><span class="di-valid di-valid--{{ $validation['statut'] }}">
                                                    @if ($validation['statut'] === 'ok')<i class="fa-light fa-circle-check" aria-hidden="true"></i>
                                                    @elseif ($validation['statut'] === 'refus')<i class="fa-light fa-circle-xmark" aria-hidden="true"></i>
                                                    @elseif ($etat['valider'])<i class="fa-light fa-clock" aria-hidden="true"></i>@endif
                                                    {{ $validation['statut'] === 'aucune' && $etat['valider'] ? 'En attente du client' : $validation['libelle'] }}
                                                </span></dd>
                                            </div>
                                            <div>
                                                <dt>Demandée le</dt>
                                                <dd>{{ $demande->date_demande?->format('d/m/Y') ?: '—' }}</dd>
                                            </div>
                                        </dl>
                                        <div class="di__actions">
                                            <a class="btn btn-outline-secondary" href="{{ route('admin.clients.demandes-interventions.fiche.pdf', [$client, $demande]) }}" target="_blank" rel="noopener">
                                                <i class="fa-light fa-file-pdf me-1" aria-hidden="true"></i>Fiche PDF
                                            </a>
                                            <a class="btn btn-primary" href="{{ route('admin.clients.demandes-interventions.edit', [$client, $demande]) }}">
                                                Ouvrir la demande<i class="fa-light fa-arrow-right ms-2" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                        @unless ($demande->etat)
                                            <p class="di__note"><i class="fa-light fa-triangle-exclamation" aria-hidden="true"></i>Aucun état : à qualifier depuis la demande.</p>
                                        @endunless
                                    </div>
                                </section>
                            </div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="apercu-di__pied">
            <span>{{ $dernieresDemandesInterventions->count() }} dernière(s) sur {{ $nombreDemandesInterventions }}</span>
            <a href="{{ route('admin.clients.toutes-demandes-interventions.list', ['s' => ['client_id' => $client->id]]) }}" class="text-decoration-none">
                Voir la liste complète <i class="fa-light fa-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</div>

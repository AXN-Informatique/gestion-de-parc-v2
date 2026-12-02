{{-- Carte « Suivi » de la fiche demande : résumé des comptes-rendus (legacy
     `clt_tache.php`, boucle sur les interventions) et des fichiers joints
     (bloc « Fichiers attachés »). Le travail sur ces deux listes se fait dans
     l'espace « Suivi » (App\Livewire\SuiviDemandeModal), ouvert par
     l'événement `ouvrir-suivi`. Styles : horizon/components/_suivi.scss. --}}
@php
    $dernier = $interventions->sortByDesc('numero_sequence')->first();
@endphp
<section class="card mb-3 suivi-carte" aria-labelledby="suivi-carte-titre">
    <div class="card-header card-section-header">
        <h2 class="card-title h5 mb-0" id="suivi-carte-titre">
            <i class="fa-light fa-list-check" aria-hidden="true"></i> Suivi
        </h2>
        <a href="{!! route('admin.clients.demandes-interventions.interventions.list', [$client, $demande]) !!}" class="card-meta">
            Liste complète des comptes-rendus
        </a>
    </div>
    <div class="card-facts">
        <div>
            <div class="card-facts__label">Comptes-rendus</div>
            <div class="card-facts__value">
                {{ $interventions->count() }}
                @if ($dernier?->date_realisation)
                    <span class="text-body-secondary fw-normal">· dernier le {{ $dernier->date_realisation->format('d/m/Y') }}</span>
                @endif
            </div>
        </div>
        <div>
            <div class="card-facts__label">Fichiers joints</div>
            <div class="card-facts__value">{{ $fichiers->count() }}</div>
        </div>
        <div>
            <div class="card-facts__label">Temps passé</div>
            <div class="card-facts__value">{{ duree_heures_minutes((int) $demande->duree_totale_minutes) }}</div>
        </div>
    </div>
    @if ($dernier)
        <div class="suivi-carte__dernier">
            <span>Dernier compte-rendu, n° {{ $dernier->numero_sequence }} :</span>
            <p>{{ $dernier->compte_rendu ?: '—' }}</p>
        </div>
    @endif
    <div class="suivi-carte__actions">
        <button type="button" class="btn btn-primary" x-data x-on:click="$dispatch('ouvrir-suivi', { onglet: 'comptes-rendus' })">
            <i class="fa-light fa-table-columns" aria-hidden="true"></i> Ouvrir le suivi
        </button>
        <button type="button" class="btn btn-outline-primary" x-data x-on:click="$dispatch('ouvrir-suivi', { onglet: 'comptes-rendus', ajout: true })">
            <i class="fa-light fa-plus" aria-hidden="true"></i> Ajouter un compte-rendu
        </button>
        <button type="button" class="btn btn-outline-secondary" x-data x-on:click="$dispatch('ouvrir-suivi', { onglet: 'fichiers', ajout: true })">
            <i class="fa-light fa-paperclip" aria-hidden="true"></i> Joindre un fichier
        </button>
    </div>
</section>

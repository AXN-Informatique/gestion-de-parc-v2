<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Admin\PostesTransversalListing;
use App\Models\ClientLogiciel;
use App\Models\Imprimante;
use App\Models\Poste;
use App\Models\Processeur;
use App\Models\Service;
use App\Models\SystemeExploitation;
use App\Models\Utilisateur;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * Recherche transversale de postes, tous clients confondus (legacy `recherche.php`).
 *
 * Écran hors du préfixe `{client}` ; la fiche cible reste imbriquée
 * (`admin.clients.postes.edit`). Critères en query string (`s[…]`), recherche partageable.
 * Permission `manage clients` + policy des postes (le legacy la réservait au niveau 1,
 * sans équivalent ici : voir ExportTempsInterventionsController).
 *
 * Listes déroulantes reprises du legacy :
 *  - utilisateurs, imprimantes, services : actifs uniquement ;
 *  - processeurs, licences, systèmes d'exploitation : sans filtre d'activité (une valeur
 *    archivée reste une clé de recherche légitime) ;
 *  - systèmes d'exploitation : seuls ceux portés par au moins un poste.
 *
 * Limite connue, comme le legacy : ces listes n'indiquent pas le client de chaque entrée.
 */
class RecherchePostesController
{
    public function list(): View
    {
        Gate::authorize('viewAny', Poste::class);

        $listing = app(PostesTransversalListing::class);

        return view('admin.clients.recherche-postes', $listing->viewData('postes', [
            'utilisateurs' => $this->utilisateurs(),
            'imprimantes' => $this->imprimantes(),
            'processeurs' => $this->processeurs(),
            'services' => $this->services(),
            'clientsLogiciels' => $this->clientsLogiciels(),
            'systemesExploitation' => $this->systemesExploitation(),
        ]));
    }

    /**
     * @return array<int, string>
     */
    private function utilisateurs(): array
    {
        return Utilisateur::actifs()
            ->orderBy('nom')
            ->orderBy('prenom')
            ->get()
            ->mapWithKeys(fn (Utilisateur $utilisateur): array => [
                $utilisateur->id => $utilisateur->nomComplet(),
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function imprimantes(): array
    {
        return Imprimante::actifs()
            ->with('modeleImprimante.marque')
            ->orderBy('nom')
            ->get()
            ->mapWithKeys(fn (Imprimante $imprimante): array => [
                $imprimante->id => trim($imprimante->nom.' - '.$imprimante->modeleImprimante?->libelleComplet(), ' -'),
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function processeurs(): array
    {
        return Processeur::withTrashed()
            ->orderBy('nom')
            ->pluck('nom', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function services(): array
    {
        return Service::actifs()
            ->orderBy('nom')
            ->pluck('nom', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function clientsLogiciels(): array
    {
        return ClientLogiciel::withTrashed()
            ->with(['logiciel', 'typeLicence'])
            ->get()
            ->sortBy(fn (ClientLogiciel $licence): string => (string) $licence->logiciel?->nom)
            ->mapWithKeys(fn (ClientLogiciel $licence): array => [
                $licence->id => trim(($licence->logiciel?->nom ?? '')
                    .($licence->typeLicence !== null ? ' ('.$licence->typeLicence->libelle.')' : '')),
            ])
            ->all();
    }

    /**
     * Systèmes d'exploitation portés par au moins un poste, archivés compris
     * (legacy : `INNER JOIN` famille `os` / postes).
     *
     * @return array<int, string>
     */
    private function systemesExploitation(): array
    {
        return SystemeExploitation::withTrashed()
            ->whereIn('id', Poste::withTrashed()->whereNotNull('os_id')->select('os_id'))
            ->ordonnes()
            ->pluck('libelle', 'id')
            ->all();
    }
}

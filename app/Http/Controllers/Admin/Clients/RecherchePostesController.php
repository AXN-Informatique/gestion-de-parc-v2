<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Enums\FamilleListe;
use App\Http\Listings\Admin\PostesTransversalListing;
use App\Models\ClientLogiciel;
use App\Models\Imprimante;
use App\Models\Liste;
use App\Models\Poste;
use App\Models\Processeur;
use App\Models\Service;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Recherche transversale de postes, tous clients confondus (legacy
 * `recherche.php`).
 *
 * Écran transverse : il ne dépend d'aucun client, d'où une route hors du préfixe
 * `{client}` — mais la fiche vers laquelle il renvoie reste, elle, imbriquée
 * sous son client (`admin.clients.postes.edit`).
 *
 * Une seule action : le legacy soumettait le formulaire de critères sur
 * lui-même. Les critères passent ici par la query string (`s[…]`), comme tous
 * les listings du projet, ce qui rend une recherche partageable et rejouable.
 *
 * Permission : `manage clients`, portée par le groupe de routes et revérifiée
 * par la policy des postes. Le legacy laissait cette page hors de son tableau
 * `$permissions`, ce qui la réservait au niveau 1 (« Super-Administrateur ») ;
 * ce niveau n'a aucun équivalent ici (voir ExportTempsInterventionsController),
 * et en inventer un serait un durcissement, pas une reprise.
 *
 * Périmètre des listes déroulantes, repris tel quel du legacy :
 *  - utilisateurs, imprimantes et services : actifs uniquement ;
 *  - processeurs, licences logicielles et systèmes d'exploitation : pas de
 *    filtre d'activité (le legacy n'en avait aucun sur ces trois critères), donc
 *    archives comprises — sur un écran de recherche, une valeur archivée reste
 *    une clé de recherche légitime puisque des postes la portent encore ;
 *  - systèmes d'exploitation, en plus : seuls ceux réellement portés par au
 *    moins un poste, pas toute la famille `os` du référentiel.
 *
 * Les listes d'utilisateurs, d'imprimantes, de services et de licences ne
 * précisent pas le client auquel chaque entrée appartient : le legacy ne le
 * faisait pas non plus. C'est une limite connue de cet écran, laissée en l'état
 * pour ne pas s'écarter de la source sans mandat.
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
     * Systèmes d'exploitation réellement utilisés par au moins un poste (legacy :
     * `INNER JOIN` entre la famille `os` et la table des postes, et non le
     * référentiel entier).
     *
     * Les postes archivés comptent, comme partout sur cet écran qui les liste.
     *
     * @return array<int, string>
     */
    private function systemesExploitation(): array
    {
        return Liste::withTrashed()
            ->pourFamille(FamilleListe::Os)
            ->whereIn('id', Poste::withTrashed()->whereNotNull('os_id')->select('os_id'))
            ->ordonnes()
            ->pluck('libelle', 'id')
            ->all();
    }
}

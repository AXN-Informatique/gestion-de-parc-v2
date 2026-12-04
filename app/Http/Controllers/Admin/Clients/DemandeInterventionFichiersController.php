<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Services\FichiersJoints;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Téléchargement des fichiers joints d'une demande d'intervention. Ajout,
 * modification et suppression se font dans l'espace « Suivi »
 * (App\Livewire\SuiviDemandeModal). Remplace les popups legacy
 * `clt_tache_fichier_pop.php` et `clt_tache_fichier_telechargement.php`.
 *
 * Les fichiers sont des media Spatie de la demande : pas de policy dédiée, chaque
 * action repasse par `update` sur la demande parente.
 * Failles legacy fermées : contrôle de rôle absent, suppression sans vérifier
 * l'appartenance du fichier, nom physique reconstruit à la main. Ici `{demande}` et
 * `{media}` sont résolus en cascade (scopeBindings) et la collection est revérifiée.
 */
class DemandeInterventionFichiersController
{
    public function __construct(private readonly FichiersJoints $fichiersJoints) {}

    /**
     * Téléchargement forcé (legacy `clt_tache_fichier_telechargement.php`).
     * Sans guard `client` (Phase 9), l'habilitation exigée est celle de l'écran
     * de la demande.
     */
    public function download(
        Client $client,
        DemandeIntervention $demande,
        Media $media,
        Request $request,
    ): StreamedResponse {
        Gate::authorize('update', $demande);

        $this->fichiersJoints->verifierAppartenance($demande, $media);

        return $media->toResponse($request);
    }
}

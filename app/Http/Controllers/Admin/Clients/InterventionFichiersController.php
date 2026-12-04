<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Requests\Admin\Clients\InterventionFichierRequest;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Services\FichiersJoints;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fichiers joints d'un compte-rendu d'intervention. Remplace la popup legacy
 * `clt_tache_fichier_pop.php` (contexte `fichier_attache_a=intervention`) et
 * `clt_tache_fichier_telechargement.php`.
 *
 * Même patron et mêmes correctifs de sécurité que DemandeInterventionFichiersController,
 * un niveau d'imbrication en plus (client, demande, intervention, media). Contrôleurs
 * distincts : modèles, collections et disques différents.
 */
class InterventionFichiersController
{
    public function __construct(private readonly FichiersJoints $fichiersJoints) {}

    public function store(
        Client $client,
        DemandeIntervention $demande,
        Intervention $intervention,
        InterventionFichierRequest $request,
    ): RedirectResponse {
        Gate::authorize('update', $intervention);

        $this->fichiersJoints->enregistrer($intervention, $request->validated('titre'), $request->file('fichier'));

        notify()->success('Le fichier a été ajouté.');

        return to_route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]);
    }

    /**
     * Renomme le document et/ou remplace son fichier (nouveau media créé avant retrait
     * de l'ancien : la media library ne remplace pas le binaire d'un media).
     */
    public function update(
        Client $client,
        DemandeIntervention $demande,
        Intervention $intervention,
        Media $media,
        InterventionFichierRequest $request,
    ): RedirectResponse {
        Gate::authorize('update', $intervention);

        $this->fichiersJoints->verifierAppartenance($intervention, $media);

        $this->fichiersJoints->enregistrer($intervention, $request->validated('titre'), $request->file('fichier'), $media);

        notify()->success('Le fichier a été modifié.');

        return to_route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]);
    }

    public function destroy(
        Client $client,
        DemandeIntervention $demande,
        Intervention $intervention,
        Media $media,
    ): RedirectResponse {
        Gate::authorize('update', $intervention);

        $this->fichiersJoints->verifierAppartenance($intervention, $media);

        $media->delete();

        notify()->success('Le fichier a été supprimé.');

        return to_route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]);
    }

    /**
     * Téléchargement forcé du document (legacy `clt_tache_fichier_telechargement.php`).
     */
    public function download(
        Client $client,
        DemandeIntervention $demande,
        Intervention $intervention,
        Media $media,
        Request $request,
    ): StreamedResponse {
        Gate::authorize('update', $intervention);

        $this->fichiersJoints->verifierAppartenance($intervention, $media);

        return $media->toResponse($request);
    }
}

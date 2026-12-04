<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\EspaceClient\Concerns\PortailClient;
use App\Http\Requests\EspaceClient\DemandeInterventionFichierRequest;
use App\Models\DemandeIntervention;
use App\Services\FichiersJoints;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fichiers joints d'une demande, déposés depuis le portail client (remplace `clt_tache_fichier_pop.php` et `clt_tache_fichier_telechargement.php`).
 * Comme Admin\Clients\DemandeInterventionFichiersController : media Spatie sans policy dédiée, chaque action passe par `update` sur la demande parente (donc par l'appartenance à l'entreprise).
 * Failles legacy fermées : `{media}` est résolu via la demande (scopeBindings), puis la collection est revérifiée.
 */
class DemandeInterventionFichiersController
{
    use PortailClient;

    public function __construct(private readonly FichiersJoints $fichiersJoints) {}

    public function store(
        DemandeIntervention $demande,
        DemandeInterventionFichierRequest $request,
    ): RedirectResponse {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('update', $demande);

        $this->fichiersJoints->enregistrer($demande, $request->validated('titre'), $request->file('fichier'));

        notify()->success('Le fichier a été ajouté.');

        return to_route('espace-client.demandes-interventions.edit', $demande);
    }

    /**
     * Renomme le document et/ou remplace son fichier.
     * Un remplacement crée un nouveau media puis retire l'ancien (la media library ne substitue pas un binaire), dans cet ordre.
     */
    public function update(
        DemandeIntervention $demande,
        Media $media,
        DemandeInterventionFichierRequest $request,
    ): RedirectResponse {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('update', $demande);

        $this->fichiersJoints->verifierAppartenance($demande, $media);

        $this->fichiersJoints->enregistrer($demande, $request->validated('titre'), $request->file('fichier'), $media);

        notify()->success('Le fichier a été modifié.');

        return to_route('espace-client.demandes-interventions.edit', $demande);
    }

    public function destroy(DemandeIntervention $demande, Media $media): RedirectResponse
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('update', $demande);

        $this->fichiersJoints->verifierAppartenance($demande, $media);

        // Contrairement au legacy (unlink() manuel suivi d'un DELETE), la media
        // library retire l'enregistrement et le fichier physique ensemble.
        $media->delete();

        notify()->success('Le fichier a été supprimé.');

        return to_route('espace-client.demandes-interventions.edit', $demande);
    }

    /**
     * Téléchargement forcé (legacy `clt_tache_fichier_telechargement.php`, seul contrôle d'accès réel :
     * client propriétaire ou profil AXN).
     */
    public function download(
        DemandeIntervention $demande,
        Media $media,
        Request $request,
    ): StreamedResponse {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('view', $demande);

        $this->fichiersJoints->verifierAppartenance($demande, $media);

        return $media->toResponse($request);
    }
}

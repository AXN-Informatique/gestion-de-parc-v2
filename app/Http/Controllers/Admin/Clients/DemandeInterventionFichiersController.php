<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Requests\Admin\Clients\DemandeInterventionFichierRequest;
use App\Models\Client;
use App\Models\DemandeIntervention;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fichiers joints d'une demande d'intervention — remplace la popup legacy
 * `clt_tache_fichier_pop.php` (contexte `fichier_attache_a=demande`), le
 * `mode=supprimer_fichier` de `clt_tache.php` et
 * `clt_tache_fichier_telechargement.php`.
 *
 * Les fichiers ne sont pas une ressource métier autonome : ce sont des media
 * Spatie rattachés à la demande. Il n'y a donc pas de policy dédiée, chaque
 * action repasse par `update` sur la demande parente — même patron que les
 * fichiers de procédure en Phase 6.
 *
 * Les failles du legacy sur ce domaine sont fermées ici par construction :
 * - `clt_tache_fichier_pop.php` n'incluait que `inc/haut_pop.php` et échappait
 *   donc au contrôle de rôle : n'importe quel compte authentifié pouvait
 *   attacher un fichier à la demande d'un autre client ;
 * - la suppression ne vérifiait pas que le fichier appartenait bien à la demande
 *   visée, seul `id_fichier` était utilisé ;
 * - le nom physique était reconstruit à la main (`<id>.<extension>`).
 *
 * Ici, `{demande}` est résolue à travers le client et `{media}` à travers la
 * demande (scopeBindings), puis l'appartenance à la collection est revérifiée ;
 * le stockage physique est entièrement délégué à la media library.
 */
class DemandeInterventionFichiersController
{
    public function store(
        Client $client,
        DemandeIntervention $demande,
        DemandeInterventionFichierRequest $request,
    ): RedirectResponse {
        Gate::authorize('update', $demande);

        $demande
            ->addMedia($request->file('fichier'))
            ->withCustomProperties([
                'titre' => $request->validated('titre'),
                // Un fichier fraîchement déposé n'a pas encore été révisé : le
                // legacy laissait de même `date_revision` vide à l'insertion.
                'date_revision' => null,
            ])
            ->toMediaCollection(DemandeIntervention::COLLECTION_FICHIERS_JOINTS);

        notify()->success('Le fichier a été ajouté.');

        return redirect()->route('admin.clients.demandes-interventions.edit', [$client, $demande]);
    }

    /**
     * Renomme le document et/ou remplace son fichier.
     *
     * La media library ne sait pas substituer le binaire d'un media existant :
     * un remplacement crée donc un nouveau media, puis retire l'ancien. L'ordre
     * est délibéré — le fichier de remplacement est en place avant que le
     * précédent ne disparaisse.
     */
    public function update(
        Client $client,
        DemandeIntervention $demande,
        Media $media,
        DemandeInterventionFichierRequest $request,
    ): RedirectResponse {
        Gate::authorize('update', $demande);

        $this->assertFichierDeLaDemande($demande, $media);

        $titre = $request->validated('titre');

        if ($request->hasFile('fichier')) {
            $demande
                ->addMedia($request->file('fichier'))
                ->withCustomProperties([
                    'titre' => $titre,
                    'date_revision' => now()->toDateString(),
                ])
                ->toMediaCollection(DemandeIntervention::COLLECTION_FICHIERS_JOINTS);

            $media->delete();
        } else {
            $media->setCustomProperty('titre', $titre);
            $media->save();
        }

        notify()->success('Le fichier a été modifié.');

        return redirect()->route('admin.clients.demandes-interventions.edit', [$client, $demande]);
    }

    public function destroy(Client $client, DemandeIntervention $demande, Media $media): RedirectResponse
    {
        Gate::authorize('update', $demande);

        $this->assertFichierDeLaDemande($demande, $media);

        // Contrairement au legacy (unlink() manuel suivi d'un DELETE), la media
        // library retire l'enregistrement et le fichier physique ensemble.
        $media->delete();

        notify()->success('Le fichier a été supprimé.');

        return redirect()->route('admin.clients.demandes-interventions.edit', [$client, $demande]);
    }

    /**
     * Téléchargement forcé du document (legacy
     * `clt_tache_fichier_telechargement.php`, seul fichier du domaine à
     * appliquer un vrai contrôle d'accès : client propriétaire ou profil AXN).
     *
     * Tant que le guard `client` n'existe pas (Phase 9), seul le second cas est
     * applicable : la même habilitation que l'écran de la demande est exigée.
     */
    public function download(
        Client $client,
        DemandeIntervention $demande,
        Media $media,
        Request $request,
    ): StreamedResponse {
        Gate::authorize('update', $demande);

        $this->assertFichierDeLaDemande($demande, $media);

        return $media->toResponse($request);
    }

    /**
     * Revérifie que le media visé est bien un fichier joint de cette demande.
     *
     * Le binding imbriqué garantit déjà que le media appartient à la demande ;
     * ce contrôle y ajoute la collection, pour qu'une future collection sur le
     * même modèle ne devienne pas manipulable par ces routes.
     */
    private function assertFichierDeLaDemande(DemandeIntervention $demande, Media $media): void
    {
        abort_unless(
            $media->model_type === $demande->getMorphClass()
                && (int) $media->model_id === (int) $demande->getKey()
                && $media->collection_name === DemandeIntervention::COLLECTION_FICHIERS_JOINTS,
            404
        );
    }
}

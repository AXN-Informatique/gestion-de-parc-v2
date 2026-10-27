<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Requests\Admin\Clients\ProcedureFichierRequest;
use App\Models\Client;
use App\Models\Procedure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fichiers joints d'une procédure documentaire — remplace les popups legacy
 * `procedure_fichier_pop.php` (ajout/modification), le `mode=supprimer_fichier`
 * de `procedure.php` (suppression) et `procedure_fichier_telechargement.php`
 * (téléchargement).
 *
 * Les fichiers ne sont pas une ressource métier autonome : ce sont des media
 * Spatie rattachés à la procédure. Il n'y a donc pas de policy dédiée, chaque
 * action repasse par `update` sur la procédure parente — même patron que les
 * écrans de composants de poste des Phases 3 à 5.
 *
 * Les trois failles du legacy sur ce domaine sont fermées ici par construction :
 * - `procedure_fichier_pop.php` n'incluait que `inc/haut_pop.php` et échappait
 *   donc à tout contrôle de rôle et d'appartenance : n'importe quel compte
 *   authentifié pouvait attacher un fichier à la procédure d'un autre client ;
 * - la suppression (`mode=supprimer_fichier`) ne vérifiait pas que le fichier
 *   appartenait bien à la procédure ni au client courant, seul `id_fichier`
 *   était utilisé ;
 * - le nom physique était reconstruit à la main (`<id>.<extension>`) à partir du
 *   nom d'origine stocké en base.
 *
 * Ici, `{procedure}` est résolu à travers le client (scopeBindings) et `{media}`
 * à travers la procédure, puis l'appartenance à la collection est revérifiée ;
 * le stockage physique est entièrement délégué à la media library.
 */
class ProcedureFichiersController
{
    public function store(Client $client, Procedure $procedure, ProcedureFichierRequest $request): RedirectResponse
    {
        Gate::authorize('update', $procedure);

        $procedure
            ->addMedia($request->file('fichier'))
            ->withCustomProperties([
                'titre' => $request->validated('titre'),
                // Un fichier fraîchement déposé n'a pas encore été révisé :
                // le legacy laissait de même `date_revision` vide à l'insertion.
                'date_revision' => null,
            ])
            ->toMediaCollection(Procedure::COLLECTION_FICHIERS_JOINTS);

        notify()->success('Le fichier a été ajouté.');

        return redirect()->route('admin.clients.procedures.edit', [$client, $procedure]);
    }

    /**
     * Renomme le document et/ou remplace son fichier (legacy : remplacement
     * optionnel, seul le titre pouvait changer).
     *
     * La media library ne sait pas substituer le binaire d'un media existant :
     * un remplacement crée donc un nouveau media, puis retire l'ancien. L'ordre
     * est délibéré — le fichier de remplacement est en place avant que le
     * précédent ne disparaisse, un échec ne laisse pas la procédure sans
     * document.
     */
    public function update(Client $client, Procedure $procedure, Media $media, ProcedureFichierRequest $request): RedirectResponse
    {
        Gate::authorize('update', $procedure);

        $this->assertFichierDeLaProcedure($procedure, $media);

        $titre = $request->validated('titre');

        if ($request->hasFile('fichier')) {
            $procedure
                ->addMedia($request->file('fichier'))
                ->withCustomProperties([
                    'titre' => $titre,
                    // Le legacy horodatait la révision à chaque passage dans la
                    // popup ; ici seul un vrai remplacement de fichier la date.
                    'date_revision' => now()->toDateString(),
                ])
                ->toMediaCollection(Procedure::COLLECTION_FICHIERS_JOINTS);

            $media->delete();
        } else {
            $media->setCustomProperty('titre', $titre);
            $media->save();
        }

        notify()->success('Le fichier a été modifié.');

        return redirect()->route('admin.clients.procedures.edit', [$client, $procedure]);
    }

    public function destroy(Client $client, Procedure $procedure, Media $media): RedirectResponse
    {
        Gate::authorize('update', $procedure);

        $this->assertFichierDeLaProcedure($procedure, $media);

        // Contrairement au legacy (unlink() manuel suivi d'un DELETE, avec un
        // die() en cas d'échec), la media library retire l'enregistrement et le
        // fichier physique ensemble.
        $media->delete();

        notify()->success('Le fichier a été supprimé.');

        return redirect()->route('admin.clients.procedures.edit', [$client, $procedure]);
    }

    /**
     * Téléchargement forcé du document (legacy
     * `procedure_fichier_telechargement.php`, seul fichier du domaine à
     * appliquer un vrai contrôle d'accès).
     *
     * Le legacy accordait l'accès à un client sur ses propres procédures
     * marquées `visible_client`, ou à tout profil ADM. Tant que le guard
     * `client` n'existe pas (Phase 9), seul le second cas est applicable : la
     * même habilitation que l'écran de la procédure est donc exigée.
     */
    public function download(Client $client, Procedure $procedure, Media $media, Request $request): StreamedResponse
    {
        Gate::authorize('update', $procedure);

        $this->assertFichierDeLaProcedure($procedure, $media);

        return $media->toResponse($request);
    }

    /**
     * Revérifie que le media visé est bien un fichier joint de cette procédure.
     *
     * Le binding imbriqué (scopeBindings) garantit déjà que le media appartient
     * à la procédure ; ce contrôle y ajoute la collection, pour qu'une future
     * collection sur le même modèle ne devienne pas manipulable par ces routes.
     */
    private function assertFichierDeLaProcedure(Procedure $procedure, Media $media): void
    {
        abort_unless(
            $media->model_type === $procedure->getMorphClass()
                && (int) $media->model_id === (int) $procedure->getKey()
                && $media->collection_name === Procedure::COLLECTION_FICHIERS_JOINTS,
            404
        );
    }
}

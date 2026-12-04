<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Client;
use App\Models\Procedure;
use App\Rules\FichierJointAutorise;
use App\Services\FichiersJoints;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Modale de modification d'une procédure (legacy `procedure.php` en
 * modification), ouverte depuis la liste des procédures du client par
 * l'événement navigateur `modifier-procedure` (détail : id).
 *
 * Procédure : mêmes règles que ProcedureRequest ; `date_revision` est remise au
 * jour à chaque enregistrement, comme le legacy (`NOW()`). L'enregistrement
 * recharge la liste.
 *
 * Fichiers joints (legacy `procedure_fichier_pop.php`) : ajout, renommage,
 * remplacement et suppression enregistrés tout de suite, la modale restant
 * ouverte ; la liste est rechargée à la fermeture pour son compteur. Un
 * remplacement crée un nouveau media avant de retirer l'ancien, la media
 * library ne sachant pas substituer un binaire. Le téléchargement garde sa
 * route.
 */
class ModificationProcedureModal extends Component
{
    use WithFileUploads;

    public Client $client;

    public ?Procedure $procedure = null;

    public string $titre = '';

    public bool $visibleClient = false;

    public string $description = '';

    public ?int $fichierCibleId = null;

    public string $fichierTitre = '';

    public ?TemporaryUploadedFile $fichier = null;

    /**
     * Incrémenté à chaque formulaire de fichier vierge : vide le champ fichier.
     */
    public int $version = 0;

    /**
     * Vrai dès qu'un fichier a été ajouté, modifié ou supprimé : la liste est
     * rechargée à la fermeture de la modale.
     */
    public bool $modifie = false;

    public function mount(Client $client): void
    {
        $this->client = $client;
    }

    #[On('procedure-a-modifier')]
    public function ouvrir(int $id): void
    {
        $procedure = $this->client->procedures()->find($id);

        abort_unless($procedure instanceof Procedure, 404);

        Gate::authorize('update', $procedure);

        $this->procedure = $procedure;
        $this->titre = (string) $procedure->titre;
        $this->visibleClient = (bool) $procedure->visible_client;
        $this->description = (string) $procedure->description;
        $this->revenirAjoutFichier();
    }

    public function enregistrer(): void
    {
        $procedure = $this->procedureOuverte();

        $donnees = $this->validate([
            'titre' => ['required', 'string', 'max:250'],
            'visibleClient' => ['boolean'],
            'description' => ['nullable', 'string', 'max:65535'],
        ], attributes: [
            'titre' => '« titre »',
            'visibleClient' => '« visible par le client »',
            'description' => '« description »',
        ]);

        $procedure->update([
            'titre' => $donnees['titre'],
            'visible_client' => $donnees['visibleClient'],
            'description' => $donnees['description'] === '' ? null : $donnees['description'],
            // Le legacy remettait `date_revision` à NOW() à chaque enregistrement.
            'date_revision' => now()->toDateString(),
        ]);

        notify()->success('La procédure a été modifiée.');

        $this->redirect(route('admin.clients.procedures.list', array_merge(
            ['client' => $this->client],
            session('procedures-qs', []),
        )));
    }

    public function modifierFichier(int $id): void
    {
        $media = $this->fichierDeLaProcedure($id);

        $this->fichierCibleId = $media->id;
        $this->fichierTitre = (string) $media->getCustomProperty('titre');
        $this->fichier = null;
        $this->resetValidation(['fichierTitre', 'fichier']);
    }

    public function revenirAjoutFichier(): void
    {
        $this->fichierCibleId = null;
        $this->fichierTitre = '';
        $this->fichier = null;
        $this->version++;
        $this->resetValidation(['fichierTitre', 'fichier']);
    }

    public function enregistrerFichier(): void
    {
        $procedure = $this->procedureOuverte();
        $ancien = $this->fichierCibleId !== null ? $this->fichierDeLaProcedure($this->fichierCibleId) : null;

        $this->validate([
            'fichierTitre' => ['required', 'string', 'max:250'],
            'fichier' => FichierJointAutorise::regles($ancien instanceof Media ? 'nullable' : 'required'),
        ], attributes: [
            'fichierTitre' => '« titre du document »',
            'fichier' => '« fichier »',
        ]);

        app(FichiersJoints::class)->enregistrer(
            $procedure,
            $this->fichierTitre,
            $this->fichier instanceof TemporaryUploadedFile ? $this->fichier : null,
            $ancien,
        );

        $this->apresFichier($ancien instanceof Media ? 'Le fichier a été modifié.' : 'Le fichier a été ajouté.');
    }

    public function supprimerFichier(int $id): void
    {
        // La media library retire l'enregistrement et le fichier physique ensemble.
        $this->fichierDeLaProcedure($id)->delete();

        $this->apresFichier('Le fichier a été supprimé.');
    }

    public function render(): View
    {
        return view('livewire.modification-procedure-modal', [
            'fichiers' => $this->procedure?->fichiersJoints() ?? collect(),
        ]);
    }

    private function apresFichier(string $message): void
    {
        $this->procedure?->unsetRelation('media');
        $this->revenirAjoutFichier();
        $this->modifie = true;
        $this->dispatch('procedure-toast', message: $message);
    }

    private function procedureOuverte(): Procedure
    {
        abort_unless($this->procedure instanceof Procedure, 404);

        Gate::authorize('update', $this->procedure);

        return $this->procedure;
    }

    /**
     * Fichier joint de la procédure ouverte (collection comprise), 404 sinon.
     */
    private function fichierDeLaProcedure(int $id): Media
    {
        return app(FichiersJoints::class)->trouver($this->procedureOuverte(), $id);
    }
}

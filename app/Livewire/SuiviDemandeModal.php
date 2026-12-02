<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Http\Requests\Admin\Clients\InterventionRequest;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Services\Interventions\ListesCompteRendu;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Espace de travail « Suivi » d'une demande d'intervention : ses comptes-rendus
 * et ses fichiers joints, dans une modale XL ouverte depuis la carte « Suivi »
 * de la fiche (événement navigateur `ouvrir-suivi`).
 *
 * À gauche, la liste de l'onglet courant (Comptes-rendus / Fichiers), filtrable,
 * en accordéon ; à droite, un volet qui présente le formulaire d'ajout de
 * l'onglet courant, ou le formulaire de modification de l'élément choisi.
 * L'accordéon, le filtre, la confirmation de suppression et la bascule
 * liste/volet sur mobile restent côté Alpine ; seuls le changement d'onglet ou
 * de mode et les enregistrements font un aller-retour Livewire.
 *
 * Comptes-rendus : mêmes règles que l'écran de modification
 * (InterventionRequest). Les intervenants et leurs temps restent sur la fiche
 * du compte-rendu (lien « Intervenants et temps »).
 *
 * Fichiers joints : reprise de DemandeInterventionFichiersController (titre
 * obligatoire, fichier de 20 Mo au plus ; un remplacement crée un nouveau media
 * avant de retirer l'ancien, la media library ne sachant pas substituer un
 * binaire). Le téléchargement garde sa route.
 *
 * Après un enregistrement, la modale reste ouverte : un toast confirme, et la
 * fiche est rechargée à la fermeture pour mettre à jour la carte « Suivi ».
 */
class SuiviDemandeModal extends Component
{
    use WithFileUploads;

    public const string ONGLET_COMPTES_RENDUS = 'comptes-rendus';

    public const string ONGLET_FICHIERS = 'fichiers';

    public Client $client;

    public DemandeIntervention $demande;

    public string $onglet = self::ONGLET_COMPTES_RENDUS;

    public string $mode = 'ajout';

    public ?int $cibleId = null;

    /**
     * Incrémenté à chaque nouveau formulaire : recrée les listes Virtual Select.
     */
    public int $version = 0;

    /**
     * Vrai dès qu'un enregistrement a eu lieu : la fiche est rechargée à la
     * fermeture de la modale.
     */
    public bool $modifie = false;

    /**
     * @var array<string, mixed>
     */
    public array $champs = [];

    public string $fichierTitre = '';

    public ?TemporaryUploadedFile $fichier = null;

    public function mount(Client $client, DemandeIntervention $demande): void
    {
        Gate::authorize('update', $demande);

        $this->client = $client;
        $this->demande = $demande;
        $this->champs = self::champsVides();
    }

    /**
     * Ouverture depuis la fiche, sur un onglet donné, en mode ajout.
     */
    #[On('suivi-ouvert')]
    public function ouvrir(string $onglet = self::ONGLET_COMPTES_RENDUS): void
    {
        $this->choisirOnglet($onglet);
    }

    public function choisirOnglet(string $onglet): void
    {
        $this->onglet = $onglet === self::ONGLET_FICHIERS ? self::ONGLET_FICHIERS : self::ONGLET_COMPTES_RENDUS;
        $this->revenirAjout();
    }

    public function revenirAjout(): void
    {
        $this->mode = 'ajout';
        $this->cibleId = null;
        $this->champs = self::champsVides();
        $this->fichierTitre = '';
        $this->fichier = null;
        $this->version++;
        $this->resetValidation();
    }

    public function modifierCompteRendu(int $id): void
    {
        Gate::authorize('update', $this->demande);

        $intervention = $this->demande->interventions()->findOrFail($id);

        $this->onglet = self::ONGLET_COMPTES_RENDUS;
        $this->mode = 'modification';
        $this->cibleId = $intervention->id;
        $this->champs = [
            'date_realisation' => $intervention->date_realisation?->format('Y-m-d') ?? '',
            'sujet' => (string) $intervention->sujet,
            'est_installation' => (bool) $intervention->est_installation,
            'est_maintenance' => (bool) $intervention->est_maintenance,
            'est_formation' => (bool) $intervention->est_formation,
            'objet_compte_rendu_id' => (string) $intervention->objet_compte_rendu_id,
            'client_logiciel_id' => (string) $intervention->client_logiciel_id,
            'site_id' => (string) $intervention->site_id,
            'compte_rendu' => (string) $intervention->compte_rendu,
            'pieces_vendues' => (string) $intervention->pieces_vendues,
            'duree_trajet_minutes' => (int) $intervention->duree_trajet_minutes,
            'commentaire_interne' => (string) $intervention->commentaire_interne,
            'contrat_maintenance_id' => (string) $intervention->contrat_maintenance_id,
            'hors_decompte_contrat_maintenance' => (bool) $intervention->hors_decompte_contrat_maintenance,
        ];
        $this->version++;
        $this->resetValidation();
    }

    public function enregistrerCompteRendu(): void
    {
        $modification = $this->mode === 'modification' && $this->cibleId !== null;

        Gate::authorize($modification ? 'update' : 'create', $modification ? $this->demande->interventions()->findOrFail($this->cibleId) : Intervention::class);

        $donnees = Validator::make(
            InterventionRequest::normaliser($this->champs),
            InterventionRequest::regles($this->client->id),
            attributes: InterventionRequest::libelles(),
        )->validate();

        if ($modification) {
            $intervention = $this->demande->interventions()->findOrFail($this->cibleId);
            $intervention->update($donnees);
            $message = 'Le compte-rendu n° '.$intervention->numero_sequence.' a été modifié.';
        } else {
            // Numérotation incrémentale par demande (legacy : MAX+1, ou 1).
            $donnees['numero_sequence'] = (int) $this->demande->interventions()->max('numero_sequence') + 1;
            $intervention = $this->demande->interventions()->create($donnees);
            $message = 'Le compte-rendu n° '.$intervention->numero_sequence.' a été ajouté.';
        }

        // Agrégat stocké, refait à chaque écriture sur une intervention.
        $this->demande->rafraichirDureeTotale();

        $this->apresEnregistrement($message, 'cr-'.$intervention->id);
    }

    public function modifierFichier(int $id): void
    {
        Gate::authorize('update', $this->demande);

        $media = $this->fichierDeLaDemande($id);

        $this->onglet = self::ONGLET_FICHIERS;
        $this->mode = 'modification';
        $this->cibleId = $media->id;
        $this->fichierTitre = (string) $media->getCustomProperty('titre');
        $this->fichier = null;
        $this->version++;
        $this->resetValidation();
    }

    public function enregistrerFichier(): void
    {
        Gate::authorize('update', $this->demande);

        $modification = $this->mode === 'modification' && $this->cibleId !== null;

        $this->validate([
            'fichierTitre' => ['required', 'string', 'max:250'],
            'fichier' => [$modification ? 'nullable' : 'required', 'file', 'max:20480'],
        ], attributes: [
            'fichierTitre' => '« titre »',
            'fichier' => '« fichier »',
        ]);

        $ancien = $modification ? $this->fichierDeLaDemande($this->cibleId) : null;

        if ($this->fichier instanceof TemporaryUploadedFile) {
            $nouveau = $this->demande
                ->addMedia($this->fichier)
                ->withCustomProperties([
                    'titre' => $this->fichierTitre,
                    // Un fichier déposé n'est pas révisé ; un remplacement l'est.
                    'date_revision' => $ancien instanceof Media ? now()->toDateString() : null,
                ])
                ->toMediaCollection(DemandeIntervention::COLLECTION_FICHIERS_JOINTS);

            // Le remplaçant est en place avant que l'ancien ne disparaisse.
            $ancien?->delete();
            $cible = $nouveau->id;
        } else {
            $ancien->setCustomProperty('titre', $this->fichierTitre);
            $ancien->save();
            $cible = $ancien->id;
        }

        $this->apresEnregistrement($modification ? 'Le fichier a été modifié.' : 'Le fichier a été ajouté.', 'fi-'.$cible);
    }

    public function supprimerFichier(int $id): void
    {
        Gate::authorize('update', $this->demande);

        // La media library retire l'enregistrement et le fichier physique ensemble.
        $this->fichierDeLaDemande($id)->delete();

        if ($this->cibleId === $id) {
            $this->revenirAjout();
        }

        $this->modifie = true;
        $this->dispatch('suivi-toast', message: 'Le fichier a été supprimé.');
    }

    public function render(): View
    {
        $interventions = $this->demande->interventions()
            ->with(['intervenants.intervenant', 'clientLogiciel.logiciel', 'site', 'objetCompteRendu'])
            ->orderByDesc('numero_sequence')
            ->get();

        return view('livewire.suivi-demande-modal', array_merge(
            app(ListesCompteRendu::class)->pour($this->client, $this->interventionCible() ?? new Intervention),
            [
                'interventions' => $interventions,
                'fichiers' => $this->demande->fichiersJoints()->sortByDesc('created_at')->values(),
                'tempsTotal' => (int) $interventions->sum(fn (Intervention $i): int => $i->dureeTotaleMinutes()),
                'cible' => $this->onglet === self::ONGLET_FICHIERS ? $this->fichierCible() : $this->interventionCible(),
            ],
        ));
    }

    /**
     * Retour au formulaire d'ajout, élément enregistré déplié dans la liste.
     */
    private function apresEnregistrement(string $message, string $element): void
    {
        $this->revenirAjout();
        $this->modifie = true;
        $this->dispatch('suivi-toast', message: $message, element: $element);
    }

    private function interventionCible(): ?Intervention
    {
        if ($this->onglet !== self::ONGLET_COMPTES_RENDUS || $this->cibleId === null) {
            return null;
        }

        return $this->demande->interventions()->find($this->cibleId);
    }

    private function fichierCible(): ?Media
    {
        return $this->cibleId !== null ? $this->demande->fichiersJoints()->firstWhere('id', $this->cibleId) : null;
    }

    /**
     * Fichier joint de cette demande (collection comprise), 404 sinon.
     */
    private function fichierDeLaDemande(int $id): Media
    {
        $media = $this->demande->fichiersJoints()->firstWhere('id', $id);

        abort_unless($media instanceof Media, 404);

        return $media;
    }

    /**
     * @return array<string, mixed>
     */
    private static function champsVides(): array
    {
        return [
            'date_realisation' => '',
            'sujet' => '',
            'est_installation' => false,
            'est_maintenance' => false,
            'est_formation' => false,
            'objet_compte_rendu_id' => '',
            'client_logiciel_id' => '',
            'site_id' => '',
            'compte_rendu' => '',
            'pieces_vendues' => '',
            'duree_trajet_minutes' => 0,
            'commentaire_interne' => '',
            'contrat_maintenance_id' => '',
            'hors_decompte_contrat_maintenance' => false,
        ];
    }
}

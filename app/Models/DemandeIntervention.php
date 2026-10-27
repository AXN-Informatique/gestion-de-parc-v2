<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FamilleListe;
use Axn\EloquentAuthorable\AuthorableTrait;
use Axn\MediaLibraryHelpers\Models\Media;
use Database\Factories\DemandeInterventionFactory;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;

/**
 * Demande d'intervention d'un client, dite « tâche » côté legacy
 * (`t95_demande_intervention`).
 *
 * Fiche pivot du domaine : elle porte le besoin exprimé, les comptes-rendus qui
 * y répondent étant des Intervention rattachées.
 *
 * L'élément du parc concerné est une relation polymorphique (`elementable`) qui
 * remplace les quatre FK nullables mutuellement exclusives du legacy
 * (`id_poste_fk`, `id_imprimante_fk`, `id_element_reseau_fk`,
 * `id_element_telecom_fk`) : une demande porte sur zéro ou un élément, jamais
 * plusieurs — vérifié sur les données réelles (0 ligne avec deux FK renseignées
 * sur 46021).
 *
 * Aucun champ chiffré sur ce domaine, contrairement aux postes, imprimantes,
 * éléments réseau ou procédures : vérifié par recherche des appels
 * `encrypt()`/`decrypt()` dans le code legacy du domaine — la description d'une
 * demande et le compte-rendu d'une intervention sont stockés en clair.
 *
 * Fichiers joints : collection media Spatie dédiée (patron Procedure, Phase 6),
 * pas de table maison ni de wrapper AXN.
 *
 * @property int $id
 * @property int $client_id
 * @property string|null $titre
 * @property int|null $numero_ticket_client
 * @property string|null $elementable_type
 * @property int|null $elementable_id
 * @property Carbon|null $date_demande
 * @property string|null $nom_demandeur
 * @property int|null $service_id
 * @property string|null $numero_affaire
 * @property string|null $lieu_intervention
 * @property string|null $site_geographique
 * @property string $objet
 * @property string|null $description
 * @property bool|null $validee_par_administrateur
 * @property string|null $demandeur_axn
 * @property int $duree_totale_minutes
 * @property int|null $etat_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property-read Client|null $client
 * @property-read User|null $createdBy
 * @property-read Model|null $elementable
 * @property-read Liste|null $etat
 * @property-read Collection<int, Intervention> $interventions
 * @property-read int|null $interventions_count
 * @property-read MediaCollection<int, Media> $media
 * @property-read int|null $media_count
 * @property-read Service|null $service
 * @property-read User|null $updatedBy
 *
 * @method static DemandeInterventionFactory factory($count = null, $state = [])
 * @method static Builder<static>|DemandeIntervention newModelQuery()
 * @method static Builder<static>|DemandeIntervention newQuery()
 * @method static Builder<static>|DemandeIntervention query()
 * @method static Builder<static>|DemandeIntervention whereClientId($value)
 * @method static Builder<static>|DemandeIntervention whereCreatedAt($value)
 * @method static Builder<static>|DemandeIntervention whereCreatedBy($value)
 * @method static Builder<static>|DemandeIntervention whereDateDemande($value)
 * @method static Builder<static>|DemandeIntervention whereDemandeurAxn($value)
 * @method static Builder<static>|DemandeIntervention whereDescription($value)
 * @method static Builder<static>|DemandeIntervention whereDureeTotaleMinutes($value)
 * @method static Builder<static>|DemandeIntervention whereElementableId($value)
 * @method static Builder<static>|DemandeIntervention whereElementableType($value)
 * @method static Builder<static>|DemandeIntervention whereEtatId($value)
 * @method static Builder<static>|DemandeIntervention whereId($value)
 * @method static Builder<static>|DemandeIntervention whereLieuIntervention($value)
 * @method static Builder<static>|DemandeIntervention whereNomDemandeur($value)
 * @method static Builder<static>|DemandeIntervention whereNumeroAffaire($value)
 * @method static Builder<static>|DemandeIntervention whereNumeroTicketClient($value)
 * @method static Builder<static>|DemandeIntervention whereObjet($value)
 * @method static Builder<static>|DemandeIntervention whereServiceId($value)
 * @method static Builder<static>|DemandeIntervention whereSiteGeographique($value)
 * @method static Builder<static>|DemandeIntervention whereTitre($value)
 * @method static Builder<static>|DemandeIntervention whereUpdatedAt($value)
 * @method static Builder<static>|DemandeIntervention whereUpdatedBy($value)
 * @method static Builder<static>|DemandeIntervention whereValideeParAdministrateur($value)
 *
 * @mixin Model
 * @mixin IdeHelperDemandeIntervention
 */
class DemandeIntervention extends Model implements HasMedia
{
    /** @use HasFactory<DemandeInterventionFactory> */
    use AuthorableTrait;

    use HasFactory;
    use InteractsWithMedia;

    /**
     * Collection media des fichiers joints (legacy `t95_01_fichiers_joints`).
     *
     * Le titre du document (legacy `titre_fichier`) et sa date de révision
     * (legacy `date_revision`) sont portés par les `custom_properties`.
     */
    public const COLLECTION_FICHIERS_JOINTS = 'fichiers-joints';

    /**
     * Libellés des états qui closent une demande (famille `etat_tache` de
     * `listes`), utilisés par scopeEnCours().
     *
     * Résolution par libellé, faute de mieux : la colonne `code` de `listes` est
     * vide sur toute la famille (référentiel repris tel quel du legacy). C'est
     * exactement ce que faisait le legacy, qui résolvait les trois mêmes
     * libellés au runtime dans `inc/config.php` :
     *
     *   define("id_etat_termine",  ... libelle = 'Terminé' ...);
     *   define("id_etat_abandon",  ... libelle = 'Annulé / Refusé' ...);
     *   define("id_annule_interne",... libelle = 'Annulé interne' ...);
     *
     * et dont il tirait la liste « en cours » : état absent de ces trois-là, ou
     * état non renseigné (cf. doc/analyse-metier/08-taches-interventions.md,
     * « Filtrage des demandes affichées »). Les cinq autres états de la famille
     * (Non traitée, En cours de réalisation, En attente, Planifiée, Traité (en
     * attente validation)) décrivent tous une demande encore ouverte.
     *
     * @var list<string>
     */
    public const LIBELLES_ETATS_TERMINAUX = ['Terminé', 'Annulé / Refusé', 'Annulé interne'];

    protected $table = 'demandes_interventions';

    protected $fillable = [
        'client_id',
        'titre',
        'numero_ticket_client',
        'elementable_type',
        'elementable_id',
        'date_demande',
        'nom_demandeur',
        'service_id',
        'numero_affaire',
        'lieu_intervention',
        'site_geographique',
        'objet',
        'description',
        'validee_par_administrateur',
        'demandeur_axn',
        'duree_totale_minutes',
        'etat_id',
    ];

    /**
     * Résout le garde d'authentification à chaque appel.
     *
     * Même contournement que App\Models\ModeleReferentiel : le cache statique du
     * garde dans axn/laravel-eloquent-authorable survit à la reconstruction du
     * conteneur applicatif.
     */
    protected function getAuthInstance(): ?SessionGuard
    {
        $guard = app('auth')->guard($this->getGuardName());

        return $guard instanceof SessionGuard ? $guard : null;
    }

    /**
     * Collection unique de documents attachés à la demande.
     *
     * Disque privé dédié : les fichiers ne sont servis que par la route de
     * téléchargement, qui repasse par la policy — le legacy servait déjà les
     * siens par un script (`clt_tache_fichier_telechargement.php`), jamais par
     * une URL directe.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COLLECTION_FICHIERS_JOINTS)
            ->useDisk('demandes-interventions-fichiers');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Service interne du client à l'origine de la demande (legacy `id_service_fk`).
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * État de la demande — item de la famille `etat_tache` de la table générique
     * `listes` (legacy `id_etat_fk`).
     */
    public function etat(): BelongsTo
    {
        return $this->belongsTo(Liste::class, 'etat_id');
    }

    /**
     * Élément du parc concerné : Poste, Imprimante, ElementReseau ou
     * ElementTelecom — ou rien du tout (demande portant sur le parc en général,
     * cas majoritaire : 25313 demandes sur 46021 n'ont aucun élément rattaché).
     *
     * Chargée avec `withTrashed()` : les quatre modèles cibles sont archivables,
     * et l'archivage d'un matériel ne doit pas effacer rétroactivement l'élément
     * concerné d'une demande déjà enregistrée — sans quoi la fiche afficherait un
     * élément vide sans expliquer pourquoi (RT-4d, même principe que les sites
     * couverts par un contrat de maintenance).
     */
    public function elementable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /**
     * Comptes-rendus d'intervention répondant à cette demande.
     */
    public function interventions(): HasMany
    {
        return $this->hasMany(Intervention::class);
    }

    /**
     * Recalcule et enregistre la durée totale de la demande (legacy
     * `temps_total`), somme des durées de toutes ses interventions.
     *
     * Contrairement à la durée d'une intervention (accessor
     * Intervention::dureeTotaleMinutes()), celle-ci reste une colonne stockée :
     * elle agrège des dizaines de milliers de lignes filles et sert de critère
     * d'affichage et de tri sur la liste des demandes. Le risque de
     * désynchronisation du legacy est neutralisé autrement : le recalcul vit ici,
     * en un point unique, appelé après chaque écriture sur une intervention —
     * alors que le legacy ne le refaisait qu'à la suppression d'un intervenant.
     */
    public function rafraichirDureeTotale(): void
    {
        $total = $this->interventions()
            ->with('intervenants')
            ->get()
            ->sum(fn (Intervention $intervention): int => $intervention->dureeTotaleMinutes());

        $this->forceFill(['duree_totale_minutes' => (int) $total])->save();
    }

    /**
     * Prochain numéro de ticket à attribuer pour ce client (legacy : MAX+1 sur
     * les demandes du client, ou 1 si aucune).
     *
     * Extrait ici plutôt que recopié dans chaque contrôleur : la numérotation
     * est la même qu'elle soit déclenchée par un intervenant AXN depuis le
     * back-office ou par le client depuis son portail, et l'index unique
     * `(client_id, numero_ticket_client)` est le seul garde-fou des deux côtés.
     *
     * Comme le legacy, ce calcul reste exposé à une situation de course sous
     * forte concurrence ; l'index unique transforme le doublon silencieux en
     * erreur franche.
     */
    public static function prochainNumeroPour(Client $client): int
    {
        return (int) $client->demandesInterventions()->max('numero_ticket_client') + 1;
    }

    /**
     * Restreint la requête aux demandes encore ouvertes (legacy : liste « en
     * cours » de `clt_tache.php`, par opposition à la liste « terminées »).
     *
     * Une demande est en cours tant que son état n'est pas l'un des trois états
     * terminaux (cf. LIBELLES_ETATS_TERMINAUX) — état non renseigné compris,
     * cas d'une demande qu'AXN n'a pas encore prise en main.
     *
     * Le référentiel `listes` étant librement éditable depuis l'écran
     * Paramètres, les trois libellés peuvent parfaitement avoir disparu : la
     * requête n'est alors pas restreinte du tout (toutes les demandes sont
     * réputées ouvertes) plutôt que filtrée sur des identifiants devinés. C'est
     * le même parti pris que DemandesInterventionsController::etatAnnuleInterne(),
     * qui retombe sur un refus sans changement d'état.
     */
    public function scopeEnCours(Builder $query): void
    {
        $etatsTerminaux = Liste::query()
            ->pourFamille(FamilleListe::EtatTache)
            ->whereIn('libelle', self::LIBELLES_ETATS_TERMINAUX)
            ->pluck('id')
            ->all();

        if ($etatsTerminaux === []) {
            return;
        }

        // `NOT IN` ne retient jamais un NULL en SQL : la branche `whereNull` est
        // indispensable, ce n'est pas une redondance défensive.
        $query->where(function (Builder $query) use ($etatsTerminaux): void {
            $query
                ->whereNull('demandes_interventions.etat_id')
                ->orWhereNotIn('demandes_interventions.etat_id', $etatsTerminaux);
        });
    }

    /**
     * Âge de la demande, au format compact (« 3 j », « 5 h »), depuis sa date
     * de demande ou, à défaut, sa création — pas de date de résolution
     * stockée sur ce modèle, donc pas de distinction ouverte/terminée ici.
     */
    public function ageCourt(): string
    {
        $depuis = $this->date_demande ?? $this->created_at;

        return $depuis
            ->diffAsCarbonInterval(now())
            ->cascade()
            ->forHumans(['short' => true, 'parts' => 1]);
    }

    /**
     * Fichiers joints de la demande, du plus ancien au plus récent.
     */
    public function fichiersJoints(): MediaCollection
    {
        return $this->getMedia(self::COLLECTION_FICHIERS_JOINTS)
            ->sortBy('created_at')
            ->values();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Colonne à trois états depuis l'ouverture du portail client : NULL
            // (non lue par l'administrateur client), true (validée), false
            // (refusée). Le cast `boolean` laisse passer NULL tel quel — Eloquent
            // court-circuite les casts primitifs sur une valeur nulle — il n'y a
            // donc rien à changer ici pour tolérer le troisième état.
            'validee_par_administrateur' => 'boolean',
            'date_demande' => 'date',
            'numero_ticket_client' => 'integer',
            'duree_totale_minutes' => 'integer',
        ];
    }
}

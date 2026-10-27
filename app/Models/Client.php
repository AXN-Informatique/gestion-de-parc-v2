<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Archivable;
use Axn\AuthenticationLogs\AuthenticationLoggable;
use Axn\AuthenticationLogs\Contracts\AuthenticationLoggable as AuthenticationLoggableContract;
use Axn\AuthenticationLogs\Models\AuthenticationLog;
use Axn\EloquentAuthorable\AuthorableTrait;
use Database\Factories\ClientFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Support\Carbon;

/**
 * Entreprise cliente d'AXN (legacy `t01_client`).
 *
 * L'authentification extranet reste portée par l'entreprise : deux comptes
 * partagés (« utilisateur » et, si `est_complexe`, « administrateur client »)
 * sont portés directement par cette table, fidèlement au legacy. Le modèle
 * Utilisateur est un annuaire IT, pas un compte d'authentification.
 *
 * Les deux mots de passe passent par le cast `hashed` : bcrypt est appliqué
 * automatiquement à l'assignation d'une valeur en clair (no-op si la valeur est
 * déjà hashée), il n'y a donc jamais d'appel manuel à Hash::make() côté code
 * applicatif ni côté import.
 *
 * Les connexions à l'extranet sont journalisées dans `authentication_logs`
 * (axn/laravel-authentication-logs), comme celles des intervenants AXN sur le
 * guard par défaut : le trait ci-dessous est la seule chose à brancher, le
 * package écoutant déjà l'événement Illuminate\Auth\Events\Login émis par
 * `Auth::guard('client')->login()`.
 *
 * La dépréciation d'un client passe par l'archivage (soft delete) et non plus
 * par un indicateur `actif`. Le scope global d'archivage s'applique aussi à
 * l'extranet : la recherche d'identifiants de LoginRequest et la résolution du
 * client connecté par le garde `client` ignorent les clients archivés, qui ne
 * peuvent donc plus se connecter.
 *
 * @property int $id
 * @property string|null $code_prospect
 * @property string|null $raison_sociale
 * @property string|null $adresse
 * @property string|null $code_postal
 * @property string|null $ville
 * @property string|null $telephone
 * @property string|null $fax
 * @property string|null $email
 * @property string|null $site_web
 * @property string|null $identifiant_connexion
 * @property string|null $mot_de_passe
 * @property bool $est_complexe
 * @property string|null $email_administrateur
 * @property string|null $identifiant_connexion_administrateur
 * @property string|null $mot_de_passe_administrateur
 * @property Carbon|null $date_creation
 * @property int|null $intervenant_validateur_id
 * @property Carbon|null $date_validation
 * @property string|null $email_complementaire
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read Collection<int, AuthenticationLog> $authentications
 * @property-read int|null $authentications_count
 * @property-read Collection<int, ContratMaintenance> $contratsMaintenance
 * @property-read int|null $contrats_maintenance_count
 * @property-read User|null $createdBy
 * @property-read Collection<int, DemandeIntervention> $demandesInterventions
 * @property-read int|null $demandes_interventions_count
 * @property-read Collection<int, ElementReseau> $elementsReseau
 * @property-read int|null $elements_reseau_count
 * @property-read Collection<int, ElementTelecom> $elementsTelecom
 * @property-read int|null $elements_telecom_count
 * @property-read Collection<int, Imprimante> $imprimantes
 * @property-read int|null $imprimantes_count
 * @property-read User|null $intervenantValidateur
 * @property-read AuthenticationLog|null $latestAuthentication
 * @property-read Collection<int, ClientLogiciel> $logiciels
 * @property-read int|null $logiciels_count
 * @property-read Collection<int, ObjetCompteRendu> $objetsCompteRendu
 * @property-read int|null $objets_compte_rendu_count
 * @property-read Collection<int, Poste> $postes
 * @property-read int|null $postes_count
 * @property-read Collection<int, Procedure> $procedures
 * @property-read int|null $procedures_count
 * @property-read Collection<int, Service> $services
 * @property-read int|null $services_count
 * @property-read Collection<int, Site> $sites
 * @property-read int|null $sites_count
 * @property-read User|null $updatedBy
 * @property-read Collection<int, Utilisateur> $utilisateurs
 * @property-read int|null $utilisateurs_count
 *
 * @method static Builder<static>|Client actifs()
 * @method static Builder<static>|Client actifsOuCourant(array|int|null $idCourant)
 * @method static ClientFactory factory($count = null, $state = [])
 * @method static Builder<static>|Client newModelQuery()
 * @method static Builder<static>|Client newQuery()
 * @method static Builder<static>|Client onlyTrashed()
 * @method static Builder<static>|Client query()
 * @method static Builder<static>|Client whereAdresse($value)
 * @method static Builder<static>|Client whereCodePostal($value)
 * @method static Builder<static>|Client whereCodeProspect($value)
 * @method static Builder<static>|Client whereCreatedAt($value)
 * @method static Builder<static>|Client whereCreatedBy($value)
 * @method static Builder<static>|Client whereDateCreation($value)
 * @method static Builder<static>|Client whereDateValidation($value)
 * @method static Builder<static>|Client whereDeletedAt($value)
 * @method static Builder<static>|Client whereEmail($value)
 * @method static Builder<static>|Client whereEmailAdministrateur($value)
 * @method static Builder<static>|Client whereEmailComplementaire($value)
 * @method static Builder<static>|Client whereEstComplexe($value)
 * @method static Builder<static>|Client whereFax($value)
 * @method static Builder<static>|Client whereId($value)
 * @method static Builder<static>|Client whereIdentifiantConnexion($value)
 * @method static Builder<static>|Client whereIdentifiantConnexionAdministrateur($value)
 * @method static Builder<static>|Client whereIntervenantValidateurId($value)
 * @method static Builder<static>|Client whereMotDePasse($value)
 * @method static Builder<static>|Client whereMotDePasseAdministrateur($value)
 * @method static Builder<static>|Client whereRaisonSociale($value)
 * @method static Builder<static>|Client whereSiteWeb($value)
 * @method static Builder<static>|Client whereTelephone($value)
 * @method static Builder<static>|Client whereUpdatedAt($value)
 * @method static Builder<static>|Client whereUpdatedBy($value)
 * @method static Builder<static>|Client whereVille($value)
 * @method static Builder<static>|Client withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Client withoutTrashed()
 * @method static Builder<static>|Client withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperClient
 */
class Client extends Model implements AuthenticatableContract, AuthenticationLoggableContract, AuthorizableContract
{
    use Archivable;
    use Authenticatable;
    use AuthenticationLoggable;
    use AuthorableTrait;

    /**
     * Habilitations : nécessaire pour que le portail client puisse interroger le
     * Gate avec un `Client` (`Gate::forUser($client)->authorize(...)`, cf. les
     * contrôleurs de App\Http\Controllers\EspaceClient).
     *
     * Sans ce contrat, l'appel lève une TypeError avant même d'atteindre la
     * policy : spatie/laravel-permission enregistre un callback `Gate::before()`
     * dont le premier paramètre est typé `Illuminate\Contracts\Auth\Access\Authorizable`,
     * et Laravel le déclenche pour **tout** utilisateur, quel que soit le garde.
     *
     * Le trait n'apporte que `can()`/`cannot()` : aucun rôle ni permission
     * Spatie n'est attaché à un client (il n'utilise pas `HasRoles`, donc pas de
     * `checkPermissionTo()` — le callback de Spatie retourne `null` et laisse la
     * main aux policies). Les droits d'un client restent entièrement décrits par
     * DemandeInterventionPolicy et InterventionPolicy, à base d'appartenance.
     */
    use Authorizable;

    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    protected $fillable = [
        'code_prospect',
        'raison_sociale',
        'adresse',
        'code_postal',
        'ville',
        'telephone',
        'fax',
        'email',
        'site_web',
        'identifiant_connexion',
        'mot_de_passe',
        'est_complexe',
        'email_administrateur',
        'identifiant_connexion_administrateur',
        'mot_de_passe_administrateur',
        'date_creation',
        'intervenant_validateur_id',
        'date_validation',
        'email_complementaire',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'mot_de_passe',
        'mot_de_passe_administrateur',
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
     * Colonne consultée par la mécanique d'authentification native de Laravel
     * (ex. `Auth::guard('client')->validate()`), non utilisée en pratique :
     * la connexion réelle (App\Http\Controllers\EspaceClient\LoginController)
     * vérifie manuellement les 2 couples identifiant/mot de passe possibles
     * (compte utilisateur et compte administrateur) avant d'appeler
     * `Auth::guard('client')->login()` directement. Ce défaut sur le couple
     * "utilisateur" ne sert qu'à satisfaire l'interface Authenticatable.
     */
    public function getAuthPassword(): string
    {
        return (string) $this->mot_de_passe;
    }

    /**
     * Pas de notification « nouvel appareil » sur un compte client.
     *
     * Le compte n'est pas nominatif : il est partagé par toutes les personnes
     * de l'entreprise cliente, une alerte de connexion depuis un poste inconnu
     * n'aurait donc aucun destinataire pertinent et serait déclenchée en
     * permanence. Le modèle n'est de surcroît pas Notifiable, contrairement aux
     * comptes intervenants du guard par défaut.
     */
    public function sendNewDeviceNotification(): bool
    {
        return false;
    }

    /**
     * Services internes (organigramme) du client (legacy `t12_service`).
     */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    /**
     * Sites (établissements) du client (legacy `t17_site`).
     */
    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    /**
     * Annuaire des utilisateurs de postes du client (legacy `t02_utilisateur`).
     */
    public function utilisateurs(): HasMany
    {
        return $this->hasMany(Utilisateur::class);
    }

    /**
     * Postes informatiques du client (legacy `t03_poste`).
     */
    public function postes(): HasMany
    {
        return $this->hasMany(Poste::class);
    }

    /**
     * Imprimantes installées chez le client (legacy `t10_imprimante`).
     */
    public function imprimantes(): HasMany
    {
        return $this->hasMany(Imprimante::class);
    }

    /**
     * Licences logicielles détenues par le client
     * (legacy `t01_08_client_logiciel`) — pas le catalogue global des logiciels,
     * qui est un référentiel partagé (modèle Logiciel).
     */
    public function logiciels(): HasMany
    {
        return $this->hasMany(ClientLogiciel::class);
    }

    /**
     * Contrats de maintenance souscrits par le client
     * (legacy `t90_contrat_maintenance`).
     */
    public function contratsMaintenance(): HasMany
    {
        return $this->hasMany(ContratMaintenance::class);
    }

    /**
     * Procédures documentaires du client (legacy `t16_procedure`).
     */
    public function procedures(): HasMany
    {
        return $this->hasMany(Procedure::class);
    }

    /**
     * Demandes d'intervention (« tâches ») émises par le client
     * (legacy `t95_demande_intervention`).
     */
    public function demandesInterventions(): HasMany
    {
        return $this->hasMany(DemandeIntervention::class);
    }

    /**
     * Référentiel d'objets de compte-rendu propre au client
     * (legacy `t19_objets_compte_rendu`) : une nomenclature par client, pas un
     * référentiel global partagé comme ceux du domaine Paramètres.
     */
    public function objetsCompteRendu(): HasMany
    {
        return $this->hasMany(ObjetCompteRendu::class);
    }

    /**
     * Éléments réseau du client (legacy `t15_element_reseau`).
     */
    public function elementsReseau(): HasMany
    {
        return $this->hasMany(ElementReseau::class);
    }

    /**
     * Éléments télécom du client (table legacy déjà nommée `elements_telecom`).
     */
    public function elementsTelecom(): HasMany
    {
        return $this->hasMany(ElementTelecom::class);
    }

    /**
     * Relation utilisée pour résoudre une sous-ressource imbriquée (scopeBindings).
     *
     * Laravel déduit ce nom en pluralisant le paramètre de route
     * (`Str::plural(Str::camel($childType))`), ce qui donnerait ici
     * `elementReseaus` et `elementTelecoms` : le pluriel français porte sur le
     * premier mot, pas sur le dernier. Ces cas sont corrigés ici plutôt que de
     * déformer le nom des relations.
     *
     * Phase 7 ajoute deux cas de la même famille : le paramètre `{demande}`
     * donnerait `demandes` (relation inexistante, elle s'appelle
     * `demandesInterventions` — le paramètre reste court pour ne pas alourdir
     * une URL déjà imbriquée à trois niveaux), et `{objet_compte_rendu}`
     * donnerait `objetCompteRendus` au lieu de `objetsCompteRendu`.
     *
     * Phase 8 en ajoute un troisième : le paramètre `{contrat}` (court, pour la
     * même raison) donnerait `contrats` au lieu de `contratsMaintenance`.
     *
     * @param  string  $childType
     */
    protected function childRouteBindingRelationshipName($childType): string
    {
        return match ($childType) {
            'element_reseau' => 'elementsReseau',
            'element_telecom' => 'elementsTelecom',
            'demande' => 'demandesInterventions',
            'objet_compte_rendu' => 'objetsCompteRendu',
            'contrat' => 'contratsMaintenance',
            default => parent::childRouteBindingRelationshipName($childType),
        };
    }

    /**
     * Intervenant AXN ayant validé la gestion de parc pour ce client
     * (legacy `t01_client.id_tech_validation` vers `t98_intervenant`).
     */
    public function intervenantValidateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'intervenant_validateur_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'est_complexe' => 'boolean',
            'date_creation' => 'date',
            'date_validation' => 'date',
            'mot_de_passe' => 'hashed',
            'mot_de_passe_administrateur' => 'hashed',
        ];
    }
}

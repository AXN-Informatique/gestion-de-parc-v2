<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Archivable;
use Axn\EloquentAuthorable\AuthorableTrait;
use Database\Factories\PosteFactory;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Poste informatique d'un client (legacy `t03_poste`).
 *
 * Seul `client_id` est obligatoire : toutes les autres colonnes sont nullables,
 * une fiche incomplète étant un état normal et attendu du parc (c'est même ce
 * que l'indicateur de complétude sert à signaler).
 *
 * Chiffrement réversible (cast `encrypted`, jamais bcrypt, jamais d'appel manuel
 * à Crypt::encryptString()) sur les deux champs que le legacy chiffrait déjà
 * (`clt_poste_frm.php` : `encrypt()`/`decrypt()` sur `details` et
 * `password_bios`), le support AXN devant pouvoir les relire.
 *
 * Douze colonnes legacy ne sont pas reprises (`immobilise`, `libelle_comptable`,
 * `num_immo_comptable`, `commentaires`, `prix_achat`, `date_achat_immo`,
 * `date_debut_immo`, `duree_immo`, `valeur_residuelle`, `present`, `date_sortie`,
 * `cause_absence`) : reliquat mort d'un suivi d'immobilisation comptable déjà
 * supprimé, sans aucune occurrence dans le code legacy actuel — même famille que
 * les familles de listes `type_immobilisation`/`immo_absence` écartées en Phase 1
 * (décision D5).
 *
 * La dépréciation d'un poste passe par l'archivage (soft delete) et non plus par
 * un indicateur `actif`. Les composants rattachés (écrans, cartes, périphériques,
 * utilisateurs, imprimantes, licences, configurations réseau) restent en base :
 * archiver un poste n'est pas le supprimer.
 *
 * @property int $id
 * @property int $client_id
 * @property int|null $site_id
 * @property int|null $service_id
 * @property string|null $nom
 * @property int|null $processeur_id
 * @property string|null $frequence_processeur
 * @property int|null $capacite_disque_dur_go
 * @property int|null $capacite_memoire_mo
 * @property int|null $type_memoire_id
 * @property int|null $nombre_emplacements_memoire
 * @property int|null $nombre_emplacements_libres
 * @property int|null $os_id
 * @property string|null $numero_serie_os
 * @property int|null $modele_poste_id
 * @property string|null $numero_serie
 * @property Carbon|null $date_achat
 * @property int|null $duree_garantie_mois
 * @property string|null $notes
 * @property string|null $mot_de_passe_bios
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read Collection<int, Carte> $cartes
 * @property-read int|null $cartes_count
 * @property-read Client|null $client
 * @property-read User|null $createdBy
 * @property-read Collection<int, DemandeIntervention> $demandesInterventions
 * @property-read int|null $demandes_interventions_count
 * @property-read Collection<int, Ecran> $ecrans
 * @property-read int|null $ecrans_count
 * @property-read Collection<int, Imprimante> $imprimantes
 * @property-read int|null $imprimantes_count
 * @property-read Collection<int, ClientLogiciel> $logiciels
 * @property-read int|null $logiciels_count
 * @property-read ModelePoste|null $modelePoste
 * @property-read SystemeExploitation|null $os
 * @property-read Collection<int, Peripherique> $peripheriques
 * @property-read int|null $peripheriques_count
 * @property-read Processeur|null $processeur
 * @property-read Collection<int, PosteProtocole> $protocoles
 * @property-read int|null $protocoles_count
 * @property-read Service|null $service
 * @property-read Site|null $site
 * @property-read TypeMemoire|null $typeMemoire
 * @property-read User|null $updatedBy
 * @property-read Collection<int, Utilisateur> $utilisateurs
 * @property-read int|null $utilisateurs_count
 *
 * @method static Builder<static>|Poste actifs()
 * @method static Builder<static>|Poste actifsOuCourant(array|int|null $idCourant)
 * @method static PosteFactory factory($count = null, $state = [])
 * @method static Builder<static>|Poste garantieBientotExpiree(int $joursAvance = 30)
 * @method static Builder<static>|Poste newModelQuery()
 * @method static Builder<static>|Poste newQuery()
 * @method static Builder<static>|Poste onlyTrashed()
 * @method static Builder<static>|Poste query()
 * @method static Builder<static>|Poste whereCapaciteDisqueDurGo($value)
 * @method static Builder<static>|Poste whereCapaciteMemoireMo($value)
 * @method static Builder<static>|Poste whereClientId($value)
 * @method static Builder<static>|Poste whereCreatedAt($value)
 * @method static Builder<static>|Poste whereCreatedBy($value)
 * @method static Builder<static>|Poste whereDateAchat($value)
 * @method static Builder<static>|Poste whereDeletedAt($value)
 * @method static Builder<static>|Poste whereDureeGarantieMois($value)
 * @method static Builder<static>|Poste whereFrequenceProcesseur($value)
 * @method static Builder<static>|Poste whereId($value)
 * @method static Builder<static>|Poste whereModelePosteId($value)
 * @method static Builder<static>|Poste whereMotDePasseBios($value)
 * @method static Builder<static>|Poste whereNom($value)
 * @method static Builder<static>|Poste whereNombreEmplacementsLibres($value)
 * @method static Builder<static>|Poste whereNombreEmplacementsMemoire($value)
 * @method static Builder<static>|Poste whereNotes($value)
 * @method static Builder<static>|Poste whereNumeroSerie($value)
 * @method static Builder<static>|Poste whereNumeroSerieOs($value)
 * @method static Builder<static>|Poste whereOsId($value)
 * @method static Builder<static>|Poste whereProcesseurId($value)
 * @method static Builder<static>|Poste whereServiceId($value)
 * @method static Builder<static>|Poste whereSiteId($value)
 * @method static Builder<static>|Poste whereTypeMemoireId($value)
 * @method static Builder<static>|Poste whereUpdatedAt($value)
 * @method static Builder<static>|Poste whereUpdatedBy($value)
 * @method static Builder<static>|Poste withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Poste withoutTrashed()
 * @method static Builder<static>|Poste withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperPoste
 */
class Poste extends Model
{
    use Archivable;
    use AuthorableTrait;

    /** @use HasFactory<PosteFactory> */
    use HasFactory;

    protected $fillable = [
        'client_id',
        'site_id',
        'service_id',
        'nom',
        'processeur_id',
        'frequence_processeur',
        'capacite_disque_dur_go',
        'capacite_memoire_mo',
        'type_memoire_id',
        'nombre_emplacements_memoire',
        'nombre_emplacements_libres',
        'os_id',
        'numero_serie_os',
        'modele_poste_id',
        'numero_serie',
        'date_achat',
        'duree_garantie_mois',
        'notes',
        'mot_de_passe_bios',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'mot_de_passe_bios',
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

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Site (établissement) où se trouve le poste (legacy `id_site_fk`).
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Service interne auquel le poste est rattaché (legacy `id_service_fk`).
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Processeur du référentiel (legacy `id_processeur_fk`).
     */
    public function processeur(): BelongsTo
    {
        return $this->belongsTo(Processeur::class);
    }

    /**
     * Type de mémoire — item de la famille `type_memoire`
     * (legacy `id_type_memoire_fk`).
     */
    public function typeMemoire(): BelongsTo
    {
        return $this->belongsTo(TypeMemoire::class, 'type_memoire_id');
    }

    /**
     * Système d'exploitation — item de la famille `os` (legacy `id_os_fk`).
     */
    public function os(): BelongsTo
    {
        return $this->belongsTo(SystemeExploitation::class, 'os_id');
    }

    /**
     * Modèle de poste du référentiel (legacy `id_poste_modele_fk`).
     */
    public function modelePoste(): BelongsTo
    {
        return $this->belongsTo(ModelePoste::class);
    }

    /**
     * Écrans rattachés au poste (legacy `t03_09_poste_ecran`).
     */
    public function ecrans(): BelongsToMany
    {
        return $this->belongsToMany(Ecran::class, 'postes_ecrans');
    }

    /**
     * Cartes réseau rattachées au poste (legacy `t03_05_poste_carte`).
     */
    public function cartes(): BelongsToMany
    {
        return $this->belongsToMany(Carte::class, 'postes_cartes');
    }

    /**
     * Périphériques rattachés au poste (legacy `t03_13_poste_peripherique`).
     */
    public function peripheriques(): BelongsToMany
    {
        return $this->belongsToMany(Peripherique::class, 'postes_peripheriques');
    }

    /**
     * Utilisateurs de l'annuaire rattachés au poste
     * (legacy `t03_02_poste_utilisateur`).
     */
    public function utilisateurs(): BelongsToMany
    {
        return $this->belongsToMany(Utilisateur::class, 'postes_utilisateurs');
    }

    /**
     * Imprimantes du client installées/accessibles sur le poste, avec l'indicateur
     * « locale » propre à cette association (legacy `t03_10_poste_imprimante`).
     */
    public function imprimantes(): BelongsToMany
    {
        return $this->belongsToMany(Imprimante::class, 'postes_imprimantes')
            ->withPivot(['est_locale', 'actif']);
    }

    /**
     * Licences logicielles du client installées sur le poste
     * (legacy `t03_08_poste_logiciel`).
     *
     * Le catalogue proposé n'est pas un référentiel global : seules les licences
     * détenues par le client du poste peuvent y être rattachées.
     */
    public function logiciels(): BelongsToMany
    {
        return $this->belongsToMany(ClientLogiciel::class, 'postes_clients_logiciels');
    }

    /**
     * Configurations réseau du poste (legacy `t03_06_poste_protocole`).
     */
    public function protocoles(): HasMany
    {
        return $this->hasMany(PosteProtocole::class);
    }

    /**
     * Demandes d'intervention portant sur ce poste — remplace la FK legacy
     * `t95_demande_intervention.id_poste_fk`, devenue la relation polymorphique
     * `elementable` en Phase 7.
     */
    public function demandesInterventions(): MorphMany
    {
        return $this->morphMany(DemandeIntervention::class, 'elementable');
    }

    /**
     * Postes encore sous garantie aujourd'hui, mais dont la garantie expire
     * dans les 30 prochains jours (`date_achat` + `duree_garantie_mois`, les
     * deux champs du legacy pour la garantie — voir `ficheComplete()`).
     *
     * Volontairement borné aux garanties qui basculent bientôt, pas à celles
     * déjà expirées : sur un parc avec des années d'ancienneté, la grande
     * majorité du matériel est hors garantie en permanence (état normal, pas
     * une alerte) — seule l'échéance à venir est actionnable. Même logique que
     * `ContratMaintenance` sur le tableau de bord.
     *
     * Ignore les postes pour lesquels l'un des deux champs n'est pas renseigné :
     * impossible de se prononcer, donc jamais compté comme une alerte.
     */
    public function scopeGarantieBientotExpiree(Builder $query, int $joursAvance = 30): void
    {
        $query->whereNotNull('date_achat')
            ->whereNotNull('duree_garantie_mois')
            ->whereRaw(
                'DATE_ADD(date_achat, INTERVAL duree_garantie_mois MONTH) BETWEEN ? AND ?',
                [now()->toDateString(), now()->addDays($joursAvance)->toDateString()]
            );
    }

    /**
     * Indique si la fiche de ce poste exige au moins un écran pour être
     * considérée comme complète (R-TPE-1) : la règle est portée par le type de
     * poste du modèle, elle n'est pas dupliquée ici.
     */
    public function exigeUnEcran(): bool
    {
        return $this->modelePoste?->exigeUnEcran() ?? false;
    }

    /**
     * Complétude de la fiche (legacy `fiche_complete`, calculé à l'identique dans
     * `clt_poste_frm.php`/`clt_poste_ecran_frm.php`/`clt_poste_logiciel_frm.php`/
     * `clt_poste_protocole_frm.php`/`clt_poste_utilisateur_frm.php` — même logique
     * dupliquée 5 fois côté legacy, ici centralisée une seule fois).
     *
     * Toutes les conditions suivantes doivent être vraies :
     *  - nom, site, service, modèle, processeur, OS, type de mémoire renseignés ;
     *  - date d'achat, durée de garantie, n° de série, capacités disque/mémoire renseignés ;
     *  - au moins un utilisateur rattaché ;
     *  - au moins un écran rattaché, mais seulement si le type de poste l'exige (`exigeUnEcran()`) ;
     *  - au moins un logiciel installé ;
     *  - au moins une configuration réseau valide (nom d'ordinateur et domaine
     *    renseignés, et adresse IP renseignée sauf si DHCP).
     *
     * Le critère « logiciel installé » ne peut pas encore être vérifié : le pivot
     * poste↔logiciel (`postes_clients_logiciels`, Phase 5) n'existe pas tant que le domaine
     * Logiciels & licences n'est pas migré. Tant que cette table est absente, ce
     * critère échoue systématiquement (fail-safe, même principe que
     * `RemplacementReferentielService::tablesNonMigrees()` en Phase 1) : aucun
     * poste ne peut donc apparaître complet avant la Phase 5, ce qui est honnête —
     * plutôt que d'ignorer un critère métier réel ou de deviner un résultat.
     *
     * Depuis l'archivage (soft delete) de ClientLogiciel : une licence archivée ne
     * compte plus comme « logiciel installé » pour ce critère (jointure sur
     * `clients_logiciels.deleted_at`), cohérent avec le fait qu'elle n'est plus
     * proposée à la saisie — même si elle reste affichée sur la fiche poste et
     * les comptes-rendus qui la désignent (RT-4d).
     */
    public function ficheComplete(): bool
    {
        $champsObligatoiresRenseignes = $this->nom !== null && $this->nom !== ''
            && $this->site_id !== null
            && $this->service_id !== null
            && $this->modele_poste_id !== null
            && $this->processeur_id !== null
            && $this->os_id !== null
            && $this->type_memoire_id !== null
            && $this->date_achat !== null
            && $this->duree_garantie_mois !== null
            && $this->numero_serie !== null && $this->numero_serie !== ''
            && $this->capacite_disque_dur_go !== null
            && $this->capacite_memoire_mo !== null;

        if (! $champsObligatoiresRenseignes) {
            return false;
        }

        if (! $this->utilisateurs()->exists()) {
            return false;
        }

        if ($this->exigeUnEcran() && ! $this->ecrans()->exists()) {
            return false;
        }

        if (! Schema::hasTable('postes_clients_logiciels') || ! DB::table('postes_clients_logiciels')
            ->join('clients_logiciels', 'clients_logiciels.id', '=', 'postes_clients_logiciels.client_logiciel_id')
            ->where('postes_clients_logiciels.poste_id', $this->id)
            ->whereNull('clients_logiciels.deleted_at')
            ->exists()) {
            return false;
        }

        return $this->protocoles()
            ->whereNotNull('nom_ordinateur')
            ->where('nom_ordinateur', '<>', '')
            ->whereNotNull('domaine')
            ->where('domaine', '<>', '')
            ->where(function (Builder $query): void {
                $query->where('dhcp', true)->orWhereNotNull('adresse_ip');
            })
            ->exists();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_achat' => 'date',
            'notes' => 'encrypted',
            'mot_de_passe_bios' => 'encrypted',
        ];
    }
}

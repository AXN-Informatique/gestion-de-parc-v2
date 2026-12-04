<?php

declare(strict_types=1);

namespace App\Services\DemandesInterventions;

use App\Models\DemandeIntervention;
use App\Models\ElementReseau;
use App\Models\ElementTelecom;
use App\Models\EtatTache;
use App\Models\Imprimante;
use App\Models\Poste;
use Illuminate\Database\Eloquent\Model;

/**
 * Présentation d'une demande d'intervention dans l'aperçu de la fiche client :
 * étiquette d'état, icône du matériel, urgence, validation client.
 *
 * `etats_taches` n'a pas de code technique (cf. DemandeIntervention::LIBELLES_ETATS_TERMINAUX) :
 * la correspondance se fait par libellé, un libellé inconnu retombe sur une étiquette neutre.
 */
final class PresentationDemande
{
    /** Âge (en jours) à partir duquel une demande ouverte passe en ambre, puis en rouge. */
    public const SEUIL_AMBRE_JOURS = 7;

    public const SEUIL_ROUGE_JOURS = 10;

    /**
     * @var array<string, array{classe: string, icone: string, court?: string, mini?: string, clos?: bool}>
     */
    private const ETATS = [
        'non traitée' => ['classe' => 'etat--danger', 'icone' => 'circle-exclamation'],
        'en cours de réalisation' => ['classe' => 'etat--primary', 'icone' => 'circle-play', 'mini' => 'En cours'],
        'en attente' => ['classe' => 'etat--warning', 'icone' => 'circle-pause'],
        'planifiée' => ['classe' => 'etat--info', 'icone' => 'calendar-day'],
        'traité (en attente validation)' => ['classe' => 'etat--valid', 'icone' => 'user-check', 'court' => 'Traité · à valider', 'mini' => 'À valider'],
        'terminé' => ['classe' => 'etat--closed etat--ok', 'icone' => 'circle-check', 'clos' => true],
        'annulé / refusé' => ['classe' => 'etat--closed', 'icone' => 'ban', 'mini' => 'Annulé', 'clos' => true],
        'annulé interne' => ['classe' => 'etat--closed', 'icone' => 'ban', 'mini' => 'Annulé', 'clos' => true],
    ];

    /**
     * @return array{libelle: string, court: string, mini: string, classe: string, icone: string, clos: bool, valider: bool}
     */
    public static function etat(?EtatTache $etat): array
    {
        if ($etat === null) {
            return [
                'libelle' => 'Sans état',
                'court' => 'Sans état',
                'mini' => 'Sans état',
                'classe' => 'etat--empty',
                'icone' => 'circle-question',
                'clos' => false,
                'valider' => false,
            ];
        }

        $libelle = (string) $etat->libelle;
        $def = self::ETATS[mb_strtolower($libelle)] ?? ['classe' => 'etat--neutral', 'icone' => 'circle'];

        return [
            'libelle' => $libelle,
            'court' => $def['court'] ?? $libelle,
            'mini' => $def['mini'] ?? $def['court'] ?? $libelle,
            'classe' => $def['classe'],
            'icone' => $def['icone'],
            'clos' => $def['clos'] ?? false,
            'valider' => mb_strtolower($libelle) === 'traité (en attente validation)',
        ];
    }

    /**
     * Icône (FontAwesome Light) et libellé accessible du matériel concerné ; `null` pour le parc en général.
     *
     * @return array{icone: string, libelle: string}|null
     */
    public static function typeMateriel(?Model $element): ?array
    {
        return match (true) {
            $element instanceof Poste => ['icone' => 'desktop', 'libelle' => 'Poste de travail'],
            $element instanceof Imprimante => ['icone' => 'print', 'libelle' => 'Imprimante'],
            $element instanceof ElementReseau => ['icone' => 'network-wired', 'libelle' => 'Élément réseau'],
            $element instanceof ElementTelecom => ['icone' => 'phone', 'libelle' => 'Élément télécom'],
            default => null,
        };
    }

    /**
     * Urgence d'une demande ouverte dont une action interne est attendue (« Traité, à valider »
     * attend le client).
     *
     * @return 'amber'|'red'|null
     */
    public static function urgence(DemandeIntervention $demande): ?string
    {
        $etat = self::etat($demande->etat);

        if ($etat['clos'] || $etat['valider']) {
            return null;
        }

        $depuis = $demande->date_demande ?? $demande->created_at;
        $jours = (int) abs($depuis->diffInDays(now()));

        return match (true) {
            $jours >= self::SEUIL_ROUGE_JOURS => 'red',
            $jours >= self::SEUIL_AMBRE_JOURS => 'amber',
            default => null,
        };
    }

    /**
     * Validation par l'administrateur client (colonne à trois états).
     *
     * @return array{statut: 'ok'|'refus'|'aucune', libelle: string}
     */
    public static function validation(DemandeIntervention $demande): array
    {
        return match ($demande->validee_par_administrateur) {
            true => ['statut' => 'ok', 'libelle' => 'Validée par le client'],
            false => ['statut' => 'refus', 'libelle' => 'Refusée par le client'],
            default => ['statut' => 'aucune', 'libelle' => 'Pas encore demandée'],
        };
    }
}

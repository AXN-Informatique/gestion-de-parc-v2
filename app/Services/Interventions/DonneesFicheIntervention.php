<?php

declare(strict_types=1);

namespace App\Services\Interventions;

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\ElementReseau;
use App\Models\ElementTelecom;
use App\Models\Imprimante;
use App\Models\Intervention;
use App\Models\Poste;

/**
 * Données du gabarit de fiche d'intervention
 * (`admin.clients.demandes-interventions.fiche`), communes à l'impression
 * navigateur, au PDF et au PDF joint à l'e-mail.
 *
 * Extrait de Admin\Clients\FicheInterventionController au moment de l'ouverture
 * du portail client : la fiche est le même document des deux côtés — c'est
 * d'ailleurs celui que le legacy envoyait au client par e-mail — et le dupliquer
 * aurait exposé les deux copies à diverger sur le contenu d'un document
 * contractuel.
 *
 * Aucun champ interne AXN n'entre ici : `commentaire_interne` n'est pas dans le
 * gabarit, et ce constructeur de données ne le transmet pas non plus.
 */
final class DonneesFicheIntervention
{
    /**
     * Libellé du type d'élément du parc concerné par la demande, pour la ligne
     * « Matériel concerné » de la fiche (legacy : une case cochée par type).
     *
     * @var array<class-string, string>
     */
    private const array LIBELLES_ELEMENTS = [
        Poste::class => 'Poste',
        Imprimante::class => 'Imprimante',
        ElementReseau::class => 'Élément réseau',
        ElementTelecom::class => 'Élément télécom',
    ];

    /**
     * @return array<string, mixed>
     */
    public function pour(
        Client $client,
        DemandeIntervention $demande,
        ?Intervention $intervention = null,
        bool $pourPdf = false,
        bool $envoiEnCours = false,
    ): array {
        $demande->load(['etat', 'service', 'elementable']);

        $interventions = $intervention instanceof Intervention
            ? Intervention::whereKey($intervention->getKey())->get()
            : $demande->interventions()
                ->orderBy('date_realisation')
                ->orderBy('numero_sequence')
                ->get();

        $interventions->load(['intervenants.intervenant', 'clientLogiciel.logiciel', 'media']);

        return [
            'client' => $client,
            'demande' => $demande,
            'intervention' => $intervention,
            'interventions' => $interventions,
            'libelleTypeElement' => $demande->elementable_type !== null
                ? (self::LIBELLES_ELEMENTS[$demande->elementable_type] ?? null)
                : null,
            // Statut d'envoi affiché en bas du bloc « demande » : date de
            // l'intervention ciblée, ou la plus récente de la demande.
            'dateEnvoiMail' => $intervention instanceof Intervention
                ? $intervention->date_envoi_mail
                : $demande->interventions()->max('date_envoi_mail'),
            'envoiEnCours' => $envoiEnCours,
            'pourPdf' => $pourPdf,
        ];
    }
}

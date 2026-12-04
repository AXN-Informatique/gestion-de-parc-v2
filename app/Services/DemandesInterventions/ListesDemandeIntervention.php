<?php

declare(strict_types=1);

namespace App\Services\DemandesInterventions;

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\ElementReseau;
use App\Models\ElementTelecom;
use App\Models\EtatTache;
use App\Models\Imprimante;
use App\Models\Poste;

/**
 * Listes de saisie d'une demande d'intervention (services, états, éléments du
 * parc par famille), communes à la modale d'ajout
 * (App\Livewire\AjoutDemandeInterventionModal) et à l'écran de modification.
 *
 * `$demande` porte les valeurs actuellement sélectionnées (null à la
 * création) : un service ou un élément archivés depuis restent proposés tant
 * qu'ils sont la valeur courante de la demande (RT-4d).
 */
class ListesDemandeIntervention
{
    /**
     * Niveaux du problème proposés par le legacy.
     *
     * @var array<int, string>
     */
    public const array NIVEAUX = ['Mineur', 'Majeur', 'Bloquant', 'Préventif'];

    /**
     * @return array{services: array<int, string>, etats: array<int|string, string>, elements: array<class-string, array{libelle: string, options: array<int, string>}>}
     */
    public static function pour(Client $client, ?DemandeIntervention $demande = null): array
    {
        // Élément déjà enregistré sur la demande : il reste proposé dans sa
        // liste même s'il a été archivé depuis (RT-4d), faute de quoi rouvrir
        // une demande ancienne effacerait silencieusement le matériel concerné.
        $courant = fn (string $type): ?int => $demande?->elementable_type === $type
            ? $demande->elementable_id
            : null;

        return [
            // Un service archivé depuis reste proposé tant qu'il est la valeur
            // courante de la demande (RT-4d), faute de quoi rouvrir une
            // demande ancienne effacerait silencieusement son service.
            'services' => $client->services()->actifsOuCourant($demande?->service_id)->orderBy('nom')->pluck('nom', 'id')->all(),
            'etats' => EtatTache::options(),
            // Les quatre familles d'éléments sur lesquelles une demande peut
            // porter, chacune sous son nom de classe : c'est la valeur attendue
            // par `elementable_type` (pas de morphMap dans ce projet).
            'elements' => [
                Poste::class => [
                    'libelle' => 'Poste',
                    'options' => $client->postes()
                        ->actifsOuCourant($courant(Poste::class))
                        ->orderBy('nom')
                        ->pluck('nom', 'id')
                        ->all(),
                ],
                Imprimante::class => [
                    'libelle' => 'Imprimante',
                    'options' => $client->imprimantes()
                        ->actifsOuCourant($courant(Imprimante::class))
                        ->orderBy('nom')
                        ->pluck('nom', 'id')
                        ->all(),
                ],
                ElementReseau::class => [
                    'libelle' => 'Élément réseau',
                    'options' => $client->elementsReseau()
                        ->actifsOuCourant($courant(ElementReseau::class))
                        ->orderBy('libelle')
                        ->pluck('libelle', 'id')
                        ->all(),
                ],
                ElementTelecom::class => [
                    'libelle' => 'Élément télécom',
                    'options' => $client->elementsTelecom()
                        ->orderBy('libelle')
                        ->pluck('libelle', 'id')
                        ->all(),
                ],
            ],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ParametreSimple;
use App\Services\Parametres\DedoublonnageParametresSimples;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Fusionne les doublons des paramètres simples hérités du legacy (voir
 * App\Services\Parametres\DedoublonnageParametresSimples).
 *
 * Dernière étape de la reprise des données : à lancer une fois toute la chaîne
 * d'import passée, les fiches de toutes les phases devant être rattachées avant
 * la fusion.
 */
#[Signature('parametres-simples:dedoublonner {--simulation : Affiche les fusions sans rien enregistrer}')]
#[Description('Fusionne les doublons des paramètres simples (marques, types de postes…) hérités du legacy')]
class DedoublonnerParametresSimples extends Command
{
    public function handle(DedoublonnageParametresSimples $dedoublonnage): int
    {
        $simulation = (bool) $this->option('simulation');

        $fusions = $dedoublonnage->dedoublonner($simulation);

        $this->table(
            ['Paramètre', 'Conservé', 'Supprimés', 'Fiches rattachées'],
            array_map(static fn (array $fusion): array => [
                $fusion['parametre']->libelle(),
                '#'.$fusion['conserve']->id.' '.$fusion['conserve']->libelle,
                $fusion['supprimes']->map(static fn (ParametreSimple $doublon): string => '#'.$doublon->id)->implode(', '),
                $fusion['references'],
            ], $fusions),
        );

        $nombreSupprimes = array_sum(array_map(static fn (array $fusion): int => $fusion['supprimes']->count(), $fusions));

        $this->components->info(\sprintf(
            '%s : %d groupe(s) de doublons, %d élément(s) supprimé(s).',
            $simulation ? 'Simulation, rien n’a été enregistré' : 'Doublons fusionnés',
            \count($fusions),
            $nombreSupprimes,
        ));

        return Command::SUCCESS;
    }
}

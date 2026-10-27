<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use App\Models\Poste;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Poste>
 */
class PosteFactory extends Factory
{
    protected $model = Poste::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            // Le rattachement au site, au service et au référentiel matériel est
            // laissé vide par défaut : une fiche poste incomplète est un état
            // normal du parc, les tests qui ont besoin du contraire le précisent.
            'site_id' => null,
            'service_id' => null,
            'nom' => mb_strtoupper(fake()->bothify('PC-???-##')),
            'processeur_id' => null,
            'frequence_processeur' => fake()->numerify('#.## GHz'),
            'capacite_disque_dur_go' => fake()->randomElement([256, 512, 1000]),
            'capacite_memoire_mo' => fake()->randomElement([4096, 8192, 16384]),
            'type_memoire_id' => null,
            'nombre_emplacements_memoire' => 2,
            'nombre_emplacements_libres' => 1,
            'os_id' => null,
            'numero_serie_os' => null,
            'modele_poste_id' => null,
            'numero_serie' => mb_strtoupper(fake()->bothify('??######')),
            'date_achat' => fake()->dateTimeBetween('-6 years', '-1 year')->format('Y-m-d'),
            'duree_garantie_mois' => fake()->randomElement([12, 24, 36]),
            // Les casts « encrypted » du modèle chiffrent à l'assignation.
            'notes' => null,
            'mot_de_passe_bios' => null,
        ];
    }
}

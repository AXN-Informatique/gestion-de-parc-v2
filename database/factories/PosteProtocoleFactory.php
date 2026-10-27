<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FamilleListe;
use App\Models\Liste;
use App\Models\Poste;
use App\Models\PosteProtocole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PosteProtocole>
 */
class PosteProtocoleFactory extends Factory
{
    protected $model = PosteProtocole::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'poste_id' => Poste::factory(),
            'protocole_id' => Liste::factory()->famille(FamilleListe::Protocole),
            'adresse_ip' => fake()->localIpv4(),
            'dhcp' => false,
            'nom_ordinateur' => mb_strtoupper(fake()->bothify('POSTE-##')),
            'domaine' => fake()->domainWord(),
        ];
    }

    /**
     * Configuration en adressage automatique : pas d'adresse IP fixe.
     */
    public function dhcp(): self
    {
        return $this->state([
            'dhcp' => true,
            'adresse_ip' => null,
        ]);
    }
}

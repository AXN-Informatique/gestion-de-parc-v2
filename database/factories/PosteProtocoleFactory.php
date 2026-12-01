<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Poste;
use App\Models\PosteProtocole;
use App\Models\Protocole;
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
            'protocole_id' => Protocole::factory(),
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

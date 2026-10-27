<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    protected $model = Client::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code_prospect' => null,
            'raison_sociale' => fake()->unique()->company(),
            'adresse' => fake()->streetAddress(),
            'code_postal' => fake()->numerify('#####'),
            'ville' => fake()->city(),
            'telephone' => fake()->numerify('02########'),
            'fax' => null,
            'email' => fake()->companyEmail(),
            'site_web' => fake()->domainName(),
            'identifiant_connexion' => fake()->unique()->bothify('clt-####'),
            // Le cast « hashed » du modèle applique bcrypt à l'assignation.
            'mot_de_passe' => 'password',
            'est_complexe' => false,
            'email_administrateur' => null,
            'identifiant_connexion_administrateur' => null,
            'mot_de_passe_administrateur' => null,
            'date_creation' => fake()->dateTimeBetween('-10 years')->format('Y-m-d'),
            'intervenant_validateur_id' => null,
            'date_validation' => null,
            'email_complementaire' => null,
        ];
    }

    /**
     * Client disposant en plus d'un compte « administrateur client ».
     */
    public function complexe(): self
    {
        return $this->state(fn (): array => [
            'est_complexe' => true,
            'email_administrateur' => fake()->companyEmail(),
            'identifiant_connexion_administrateur' => fake()->unique()->bothify('adm-####'),
            'mot_de_passe_administrateur' => 'password',
        ]);
    }
}

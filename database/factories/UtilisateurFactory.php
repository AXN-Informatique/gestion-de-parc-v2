<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Utilisateur>
 */
class UtilisateurFactory extends Factory
{
    protected $model = Utilisateur::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'service_id' => null,
            'nom' => fake()->lastName(),
            'prenom' => fake()->firstName(),
            'telephone' => fake()->numerify('02########'),
            'fax' => null,
            'email' => fake()->safeEmail(),
            // Les casts « encrypted » du modèle chiffrent à l'assignation.
            'identifiant_session' => fake()->userName(),
            'mot_de_passe_session' => fake()->password(),
            'email_messagerie' => fake()->safeEmail(),
            'identifiant_messagerie' => fake()->userName(),
            'mot_de_passe_messagerie' => fake()->password(),
            'alias_messagerie' => null,
            'redirections_messagerie' => null,
            'notes' => null,
            'notes_messagerie' => null,
        ];
    }
}

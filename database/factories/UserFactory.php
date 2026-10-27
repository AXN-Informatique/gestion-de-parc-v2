<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Factory des utilisateurs de l'application.
 *
 * Le package users-access fournit une factory, mais elle n'est pas
 * autochargeable (hors PSR-4 du package) et produit des données aléatoires
 * (« must_change_password », « deleted_at »…) qui rendent les tests instables.
 * Celle-ci produit par défaut un utilisateur actif et prévisible ; les cas
 * particuliers sont couverts par les états ci-dessous.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'must_change_password' => false,
            'firstname' => fake()->firstName(),
            'lastname' => fake()->lastName(),
            'is_super_admin' => false,
            'deleted_at' => null,
        ];
    }

    /**
     * Utilisateur devant changer son mot de passe à la prochaine connexion.
     */
    public function mustChangePassword(): static
    {
        return $this->state(fn (): array => ['must_change_password' => true]);
    }

    /**
     * Super-administrateur.
     */
    public function superAdmin(): static
    {
        return $this->state(fn (): array => ['is_super_admin' => true]);
    }

    /**
     * Utilisateur dont l'adresse email n'est pas vérifiée.
     */
    public function unverified(): static
    {
        return $this->state(fn (): array => ['email_verified_at' => null]);
    }

    /**
     * Utilisateur supprimé (soft delete).
     */
    public function trashed(): static
    {
        return $this->state(fn (): array => ['deleted_at' => now()->subDay()]);
    }
}

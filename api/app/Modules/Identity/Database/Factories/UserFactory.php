<?php

namespace App\Modules\Identity\Database\Factories;

use App\Modules\Identity\Enums\UserRole;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory degli utenti per test e dati di esempio.
 *
 * Di default crea un agent attivo con password "password".
 * Gli stati (admin(), operator(), su(), inactive()) cambiano ruolo o stato.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Modello creato dalla factory.
     *
     * @var class-string<User>
     */
    protected $model = User::class;

    /**
     * Valori di default.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            // Il cast "hashed" del modello applica l'hash alla password.
            'password' => 'password',
            'role' => UserRole::Agent,
            'is_active' => true,
        ];
    }

    /**
     * Utente con ruolo su.
     */
    public function su(): static
    {
        return $this->state(['role' => UserRole::Su]);
    }

    /**
     * Utente con ruolo admin.
     */
    public function admin(): static
    {
        return $this->state(['role' => UserRole::Admin]);
    }

    /**
     * Utente con ruolo operator.
     */
    public function operator(): static
    {
        return $this->state(['role' => UserRole::Operator]);
    }

    /**
     * Utente disattivato.
     */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}

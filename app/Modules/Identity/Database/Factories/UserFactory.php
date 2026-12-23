<?php

namespace App\Modules\Identity\Database\Factories;

use App\Modules\Identity\Enums\UserRole;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory degli utenti per test e dati di esempio.
 *
 * Di default crea un agent attivo con password "password" e un profilo con nome
 * e cognome casuali (in italiano, APP_FAKER_LOCALE). Gli stati cambiano ruolo o stato;
 * withProfile() imposta i dati del profilo.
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
     * Valori di default dell'account.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            // Il cast "hashed" del modello applica l'hash alla password.
            'password' => 'password',
            'role' => UserRole::Agent,
            'is_active' => true,
            'must_change_password' => false,
        ];
    }

    /**
     * Dopo la creazione dell'account crea il profilo, con nome e cognome casuali
     * se non indicati.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user) {
            $user->profile()->create([
                'first_name' => fake()->firstName(),
                'last_name' => fake()->lastName(),
            ]);
            $user->load('profile');
        });
    }

    /**
     * Imposta i dati del profilo (first_name, last_name, warehouse_id).
     *
     * @param  array<string, mixed>  $profile
     */
    public function withProfile(array $profile): static
    {
        // Eseguito dopo la creazione del profilo di default (configure): ne aggiorna i dati.
        return $this->afterCreating(function (User $user) use ($profile) {
            $user->profile?->update($profile);
        });
    }

    /** Utente con ruolo su. */
    public function su(): static
    {
        return $this->state(['role' => UserRole::Su]);
    }

    /** Utente con ruolo admin. */
    public function admin(): static
    {
        return $this->state(['role' => UserRole::Admin]);
    }

    /** Utente con ruolo operator. */
    public function operator(): static
    {
        return $this->state(['role' => UserRole::Operator]);
    }

    /** Utente disattivato. */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /** Utente con password temporanea da cambiare. */
    public function mustChangePassword(): static
    {
        return $this->state(['must_change_password' => true]);
    }
}

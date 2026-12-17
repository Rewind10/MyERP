<?php

namespace App\Modules\Identity\Database\Seeders;

use App\Modules\Identity\Enums\UserRole;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Seeder;

/**
 * Crea un utente per ciascun ruolo con le credenziali definite in .env
 * (config/myerp.php → seed_users).
 *
 * È idempotente: eseguito più volte aggiorna gli utenti esistenti invece di
 * duplicarli. Un ruolo con email o password vuota viene saltato.
 */
class IdentitySeeder extends Seeder
{
    /**
     * Esegue il seeder.
     */
    public function run(): void
    {
        /** @var array<string, array{email: ?string, password: ?string}> $users */
        $users = config('myerp.seed_users', []);

        foreach ($users as $role => $credentials) {
            if (empty($credentials['email']) || empty($credentials['password'])) {
                $this->command?->warn("Utente '{$role}' non creato: credenziali mancanti in .env");

                continue;
            }

            User::query()->updateOrCreate(
                ['email' => $credentials['email']],
                [
                    'name' => ucfirst($role),
                    'password' => $credentials['password'],
                    'role' => UserRole::from($role),
                    'is_active' => true,
                ],
            );
        }
    }
}

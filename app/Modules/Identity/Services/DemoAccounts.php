<?php

namespace App\Modules\Identity\Services;

use App\Modules\Identity\Enums\UserRole;
use App\Modules\Identity\Exceptions\DemoAccountLockedException;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Str;

/**
 * Account della modalità demo (config myerp.demo).
 *
 * Un account demo è l'utente principale di un ruolo ammesso (config myerp.seed_users,
 * credenziali nel .env), per esempio l'admin creato dal seeder. Con la modalità demo
 * attiva questi account:
 * - sono proposti in "Accedi come…" nella pagina di login;
 * - non si possono modificare (password, stato, dati), così nessun visitatore può
 *   lasciare fuori quelli successivi.
 * Con la modalità demo spenta nessun utente è un account demo.
 */
class DemoAccounts
{
    /**
     * Modalità demo attiva.
     */
    public function enabled(): bool
    {
        return (bool) config('myerp.demo.enabled');
    }

    /**
     * Account demo disponibili, nell'ordine dei ruoli configurati: solo utenti esistenti e attivi.
     *
     * @return list<User>
     */
    public function users(): array
    {
        $users = [];
        foreach ($this->emailsByRole() as $email) {
            $user = User::query()->with('profile')->where('email', $email)->where('is_active', true)->first();
            if ($user !== null) {
                $users[] = $user;
            }
        }

        return $users;
    }

    /**
     * Account demo di un ruolo, se disponibile.
     */
    public function userFor(UserRole $role): ?User
    {
        $email = $this->emailsByRole()[$role->value] ?? null;

        return $email !== null ? User::query()->where('email', $email)->first() : null;
    }

    /**
     * Indica se l'utente è un account demo.
     */
    public function isDemoUser(User $user): bool
    {
        return in_array(Str::lower($user->email), $this->emailsByRole(), true);
    }

    /**
     * Impedisce di modificare un account demo.
     *
     * @throws DemoAccountLockedException se l'utente è un account demo
     */
    public function assertModifiable(User $user): void
    {
        if ($this->isDemoUser($user)) {
            throw new DemoAccountLockedException;
        }
    }

    /**
     * Email degli account demo per ruolo (vuoto con la modalità demo spenta).
     * Il super admin non è mai un account demo, anche se elencato per errore.
     *
     * @return array<string, string>
     */
    private function emailsByRole(): array
    {
        if (! $this->enabled()) {
            return [];
        }

        /** @var list<string> $roles */
        $roles = config('myerp.demo.roles', []);
        $emails = [];
        foreach ($roles as $role) {
            $email = config("myerp.seed_users.{$role}.email");
            if ($role !== UserRole::Su->value && UserRole::tryFrom($role) !== null && is_string($email) && $email !== '') {
                $emails[$role] = Str::lower($email);
            }
        }

        return $emails;
    }
}

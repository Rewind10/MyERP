<?php

namespace App\Modules\Identity\Policies;

use App\Modules\Identity\Enums\UserRole;
use App\Modules\Identity\Models\User;

/**
 * Chi può gestire quali utenti (ADR 0005).
 *
 * - su:    gestisce gli admin;
 * - admin: gestisce agent e operator;
 * - nessuno può creare o gestire un altro su, né modificare sé stesso da qui
 *   (si eviterebbe, ad esempio, di disattivarsi da soli).
 * L'eliminazione degli utenti non è prevista: si disattivano.
 */
class UserPolicy
{
    /**
     * Ruoli che l'utente può gestire.
     *
     * @return list<UserRole>
     */
    public static function manageableRoles(User $actor): array
    {
        return match ($actor->role) {
            UserRole::Su => [UserRole::Admin],
            UserRole::Admin => [UserRole::Agent, UserRole::Operator],
            default => [],
        };
    }

    /** Accesso all'elenco: solo chi gestisce almeno un ruolo. */
    public function viewAny(User $actor): bool
    {
        return self::manageableRoles($actor) !== [];
    }

    /** Dettaglio di un utente gestibile. */
    public function view(User $actor, User $target): bool
    {
        return $this->manages($actor, $target);
    }

    /** Creazione: il ruolo del nuovo utente è verificato anche in validazione. */
    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    /** Modifica, attivazione, disattivazione e nuova password temporanea. */
    public function update(User $actor, User $target): bool
    {
        return $this->manages($actor, $target);
    }

    /**
     * L'utente da gestire ha un ruolo gestibile ed è diverso da chi agisce.
     */
    private function manages(User $actor, User $target): bool
    {
        return $actor->id !== $target->id && in_array($target->role, self::manageableRoles($actor), true);
    }
}

<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\TokenService;
use Illuminate\Support\Facades\DB;

/**
 * Caso d'uso: attivazione o disattivazione di un utente.
 *
 * La disattivazione chiude anche tutte le sue sessioni: un utente disattivato
 * non può continuare a usare token già emessi.
 */
class SetUserActive
{
    public function __construct(private readonly TokenService $tokens) {}

    public function execute(User $user, bool $active): User
    {
        return DB::transaction(function () use ($user, $active) {
            $user->update(['is_active' => $active]);

            if (! $active) {
                $this->tokens->revokeAllForUser($user);
            }

            return $user;
        });
    }
}

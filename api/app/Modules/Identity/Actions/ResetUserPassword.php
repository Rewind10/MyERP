<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\TokenService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Caso d'uso: nuova password temporanea assegnata da un amministratore.
 *
 * Chiude le sessioni aperte dell'utente e lo obbliga a cambiare la password
 * al prossimo accesso. La password viene restituita una sola volta.
 */
class ResetUserPassword
{
    public function __construct(private readonly TokenService $tokens) {}

    /**
     * @return string password temporanea in chiaro
     */
    public function execute(User $user): string
    {
        $temporaryPassword = Str::password(12);

        DB::transaction(function () use ($user, $temporaryPassword) {
            $user->update(['password' => $temporaryPassword, 'must_change_password' => true]);
            $this->tokens->revokeAllForUser($user);
        });

        return $temporaryPassword;
    }
}

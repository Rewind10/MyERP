<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;

/**
 * Caso d'uso: l'utente cambia la propria password.
 *
 * La nuova password sostituisce anche quella temporanea: l'utente non è più
 * obbligato a cambiarla e può usare tutta l'applicazione.
 */
class ChangePassword
{
    /**
     * @param  string  $newPassword  nuova password in chiaro (l'hash è applicato dal modello)
     */
    public function execute(User $user, string $newPassword): User
    {
        $user->update([
            'password' => $newPassword,
            'must_change_password' => false,
        ]);

        return $user;
    }
}

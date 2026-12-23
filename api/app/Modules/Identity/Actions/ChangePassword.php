<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Exceptions\DemoAccountLockedException;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\DemoAccounts;

/**
 * Caso d'uso: l'utente cambia la propria password.
 *
 * La nuova password sostituisce anche quella temporanea: l'utente non è più
 * obbligato a cambiarla e può usare tutta l'applicazione.
 */
class ChangePassword
{
    public function __construct(private readonly DemoAccounts $demoAccounts) {}

    /**
     * @param  string  $newPassword  nuova password in chiaro (l'hash è applicato dal modello)
     *
     * @throws DemoAccountLockedException se l'utente è un account demo
     */
    public function execute(User $user, string $newPassword): User
    {
        $this->demoAccounts->assertModifiable($user);

        $user->update([
            'password' => $newPassword,
            'must_change_password' => false,
        ]);

        return $user;
    }
}

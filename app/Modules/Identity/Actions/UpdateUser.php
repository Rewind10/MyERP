<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Data\UserData;
use App\Modules\Identity\Exceptions\DemoAccountLockedException;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\DemoAccounts;
use Illuminate\Support\Facades\DB;

/**
 * Caso d'uso: modifica di account e profilo di un utente, in transazione.
 */
class UpdateUser
{
    public function __construct(private readonly DemoAccounts $demoAccounts) {}

    /**
     * @throws DemoAccountLockedException se l'utente è un account demo
     */
    public function execute(User $user, UserData $data): User
    {
        $this->demoAccounts->assertModifiable($user);

        return DB::transaction(function () use ($user, $data) {
            $user->update([
                'email' => $data->email,
                'role' => $data->role,
            ]);

            $user->profile()->updateOrCreate([], [
                'first_name' => $data->firstName,
                'last_name' => $data->lastName,
                'warehouse_id' => $data->warehouseId,
            ]);

            // Ruolo e profilo possono essere cambiati: si ricaricano le relazioni.
            return $user->load(['roleModel', 'profile']);
        });
    }
}

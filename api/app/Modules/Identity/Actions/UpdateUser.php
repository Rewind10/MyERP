<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Data\UserData;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Caso d'uso: modifica di account e profilo di un utente, in transazione.
 */
class UpdateUser
{
    public function execute(User $user, UserData $data): User
    {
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

<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Data\UserData;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\AccountCreated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Caso d'uso: creazione di un utente con password temporanea.
 *
 * 1. In transazione: account (con must_change_password) e profilo, insieme o nessuno dei due.
 * 2. Dopo il commit: email di benvenuto (senza password), così un rollback non invia nulla.
 * 3. La password temporanea viene restituita UNA sola volta a chi crea l'utente:
 *    nel database c'è solo il suo hash.
 */
class CreateUser
{
    /**
     * @return array{0: User, 1: string} utente creato e password temporanea in chiaro
     */
    public function execute(UserData $data): array
    {
        $temporaryPassword = Str::password(12);

        $user = DB::transaction(function () use ($data, $temporaryPassword) {
            $user = User::query()->create([
                'email' => $data->email,
                'password' => $temporaryPassword,
                'role' => $data->role,
                'is_active' => true,
                'must_change_password' => true,
            ]);

            $user->profile()->create([
                'first_name' => $data->firstName,
                'last_name' => $data->lastName,
                'warehouse_id' => $data->warehouseId,
            ]);

            return $user->load(['roleModel', 'profile']);
        });

        DB::afterCommit(fn () => $user->notify(new AccountCreated));

        return [$user, $temporaryPassword];
    }
}

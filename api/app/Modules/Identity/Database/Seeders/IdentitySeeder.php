<?php

namespace App\Modules\Identity\Database\Seeders;

use App\Modules\Identity\Enums\UserRole;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Contracts\WarehouseDirectory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Utenti iniziali e di esempio.
 *
 * 1. Un utente per ruolo con le credenziali definite in .env (config/myerp.php → seed_users):
 *    sono gli account con cui si accede alla demo.
 * 2. Alcuni agent e operator di esempio con nomi casuali, per popolare gli elenchi.
 *    La loro password è casuale e non viene mostrata: servono solo come dati.
 *
 * Agent e operator vengono assegnati ai magazzini creati dal seeder di Inventory, letti
 * tramite il contratto WarehouseDirectory. Il seeder è idempotente per gli utenti principali.
 */
class IdentitySeeder extends Seeder
{
    /**
     * Esegue il seeder.
     */
    public function run(WarehouseDirectory $warehouses): void
    {
        $warehouseIds = $warehouses->activeIds();

        $this->seedMainUsers($warehouseIds[0] ?? null);
        $this->seedDemoUsers($warehouseIds);
    }

    /**
     * Utenti principali, uno per ruolo.
     */
    private function seedMainUsers(?int $warehouseId): void
    {
        /** @var array<string, array{email: ?string, password: ?string, first_name: string, last_name: string}> $users */
        $users = config('myerp.seed_users', []);

        foreach ($users as $role => $data) {
            if (empty($data['email']) || empty($data['password'])) {
                $this->command?->warn("Utente '{$role}' non creato: credenziali mancanti in .env");

                continue;
            }

            $userRole = UserRole::from($role);

            DB::transaction(function () use ($data, $userRole, $warehouseId) {
                $user = User::query()->updateOrCreate(
                    ['email' => $data['email']],
                    [
                        'password' => $data['password'],
                        'role' => $userRole,
                        'is_active' => true,
                        'must_change_password' => false,
                    ],
                );

                $user->profile()->updateOrCreate([], [
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'warehouse_id' => $this->needsWarehouse($userRole) ? $warehouseId : null,
                ]);
            });
        }
    }

    /**
     * Agent e operator di esempio, distribuiti tra i magazzini.
     *
     * @param  list<int>  $warehouseIds
     */
    private function seedDemoUsers(array $warehouseIds): void
    {
        if ($warehouseIds === [] || User::query()->count() > 4) {
            return;
        }

        foreach ($warehouseIds as $warehouseId) {
            foreach ([UserRole::Agent, UserRole::Agent, UserRole::Operator] as $role) {
                User::factory()
                    ->state(['role' => $role, 'password' => Str::password(32)])
                    ->withProfile(['warehouse_id' => $warehouseId])
                    ->create();
            }
        }
    }

    /**
     * Agent e operator appartengono a un magazzino; su e admin no.
     */
    private function needsWarehouse(UserRole $role): bool
    {
        return in_array($role, [UserRole::Agent, UserRole::Operator], true);
    }
}

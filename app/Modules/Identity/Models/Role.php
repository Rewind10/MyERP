<?php

namespace App\Modules\Identity\Models;

use App\Modules\Identity\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;

/**
 * Ruolo (tabella di riferimento "roles", ADR 0005).
 *
 * I codici coincidono con l'enum UserRole: nel codice si ragiona sull'enum,
 * nel database gli utenti puntano al ruolo con una chiave esterna.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 */
class Role extends Model
{
    /**
     * Id dei ruoli già letti, per codice: i ruoli non cambiano durante una richiesta.
     *
     * @var array<string, int>
     */
    private static array $idCache = [];

    /**
     * Id del ruolo corrispondente a un valore dell'enum.
     */
    public static function idFor(UserRole $role): int
    {
        return self::$idCache[$role->value] ??= (int) self::query()
            ->where('code', $role->value)
            ->value('id');
    }

    /**
     * Ruolo come enum.
     */
    public function toEnum(): UserRole
    {
        return UserRole::from($this->code);
    }
}

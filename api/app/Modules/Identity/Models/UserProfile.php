<?php

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Anagrafica della persona collegata a un account (relazione 1:1 con User).
 *
 * @property int $id
 * @property int $user_id
 * @property string $first_name
 * @property string $last_name
 * @property int|null $warehouse_id
 */
#[Fillable(['first_name', 'last_name', 'warehouse_id'])]
class UserProfile extends Model
{
    /**
     * Account a cui appartiene il profilo.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Nome e cognome.
     */
    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }
}

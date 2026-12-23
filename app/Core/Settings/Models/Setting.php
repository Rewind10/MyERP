<?php

namespace App\Core\Settings\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Valore personalizzato di un'impostazione di sistema.
 *
 * La tabella contiene solo le impostazioni modificate dal "su": per tutte le
 * altre vale il default di config/myerp.php. Il valore è salvato in JSON per
 * conservarne il tipo (int, bool, string).
 *
 * @property int $id
 * @property string $key
 * @property int|bool|string $value
 * @property int|null $updated_by
 * @property Carbon|null $updated_at
 */
class Setting extends Model
{
    /**
     * Campi assegnabili in massa.
     *
     * @var list<string>
     */
    protected $fillable = ['key', 'value', 'updated_by'];

    /**
     * Conversione dei campi: il valore è decodificato da JSON al suo tipo originale.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    /**
     * Utente che ha eseguito l'ultima modifica.
     *
     * Il modello utente è letto dalla configurazione di autenticazione di Laravel
     * (auth.providers.users.model): il Core non dipende direttamente dal modulo Identity.
     *
     * @return BelongsTo<Model, $this>
     */
    public function updatedBy(): BelongsTo
    {
        /** @var class-string<Model> $userModel */
        $userModel = config('auth.providers.users.model');

        return $this->belongsTo($userModel, 'updated_by');
    }
}

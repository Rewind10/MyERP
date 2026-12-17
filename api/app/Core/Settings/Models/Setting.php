<?php

namespace App\Core\Settings\Models;

use Illuminate\Database\Eloquent\Model;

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
}

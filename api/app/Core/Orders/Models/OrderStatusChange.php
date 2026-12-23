<?php

namespace App\Core\Orders\Models;

use App\Core\Orders\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Base dello storico dei cambi di stato (ADR 0007), in sola aggiunta: stato precedente,
 * nuovo stato, utente, nota (es. motivo del rifiuto) e data. Le sottoclassi indicano
 * tabella e enum degli stati nei cast.
 *
 * @property int $id
 * @property int $order_id
 * @property OrderStatus|null $from_status
 * @property OrderStatus $to_status
 * @property int|null $user_id
 * @property string|null $note
 * @property Carbon $created_at
 */
abstract class OrderStatusChange extends Model
{
    /** Il cambio di stato ha solo la data di registrazione. */
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = ['order_id', 'from_status', 'to_status', 'user_id', 'note'];
}

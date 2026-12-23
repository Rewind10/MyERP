<?php

namespace App\Core\Orders\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Base delle righe d'ordine: articolo e quantità nell'unità di misura dell'articolo.
 *
 * @property int $id
 * @property int $order_id
 * @property int $article_id
 * @property string $quantity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
abstract class OrderLine extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['order_id', 'article_id', 'quantity'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['quantity' => 'decimal:3'];
    }
}

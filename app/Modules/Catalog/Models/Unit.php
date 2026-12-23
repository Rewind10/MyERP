<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Unità di misura degli articoli.
 *
 * `decimals` indica le cifre decimali ammesse nelle quantità (massimi, poi giacenze
 * e ordini): non si può cambiare quando l'unità è già usata da un articolo, perché
 * le quantità registrate potrebbero non rispettare più la nuova regola.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property int $decimals
 * @property bool $is_active
 * @property int|null $articles_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'name', 'decimals', 'is_active'])]
class Unit extends Model
{
    /** @use HasFactory<UnitFactory> */
    use HasFactory;

    /** Massimo di cifre decimali gestite (colonne decimal con scala 3). */
    public const MAX_DECIMALS = 3;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['decimals' => 'integer', 'is_active' => 'boolean'];
    }

    /**
     * Articoli misurati in questa unità.
     *
     * @return HasMany<Article, $this>
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    /**
     * Factory del modello, nel modulo.
     */
    protected static function newFactory(): UnitFactory
    {
        return UnitFactory::new();
    }
}

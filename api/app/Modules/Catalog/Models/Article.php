<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Articolo del catalogo.
 *
 * Categoria e unità di misura sono caricate sempre insieme all'articolo ($with):
 * servono in ogni elenco e dettaglio, e così non si rischiano query N+1.
 *
 * @property int $id
 * @property string $sku
 * @property string $name
 * @property string|null $description
 * @property int $category_id
 * @property int $unit_id
 * @property string|null $barcode
 * @property bool $is_active
 * @property int|null $assignments_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Category $category
 * @property-read Unit $unit
 */
#[Fillable(['sku', 'name', 'description', 'category_id', 'unit_id', 'barcode', 'is_active'])]
class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $with = ['category', 'unit'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Assegnazioni dell'articolo agli agent.
     *
     * @return HasMany<ArticleAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(ArticleAssignment::class);
    }

    /**
     * Factory del modello, nel modulo.
     */
    protected static function newFactory(): ArticleFactory
    {
        return ArticleFactory::new();
    }
}

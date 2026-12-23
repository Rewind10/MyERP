<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Database\Factories\ArticleAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Assegnazione di un articolo a un agent, con la giacenza massima.
 *
 * L'agent è un utente del modulo Identity: qui se ne tiene solo l'id e i suoi dati
 * si leggono tramite il contratto UserDirectory (nessuna relazione Eloquent tra moduli).
 *
 * @property int $id
 * @property int $article_id
 * @property int $agent_id
 * @property string $max_stock decimale come stringa (cast "decimal:3"), per non perdere precisione
 * @property int|null $assigned_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Article $article
 */
#[Fillable(['article_id', 'agent_id', 'max_stock', 'assigned_by'])]
class ArticleAssignment extends Model
{
    /** @use HasFactory<ArticleAssignmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['max_stock' => 'decimal:3'];
    }

    /**
     * @return BelongsTo<Article, $this>
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /**
     * Factory del modello, nel modulo.
     */
    protected static function newFactory(): ArticleAssignmentFactory
    {
        return ArticleAssignmentFactory::new();
    }
}

<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Core\Validation\QuantityForUnit;
use App\Modules\Catalog\Contracts\ArticleDirectory;
use App\Modules\Catalog\Data\ArticleSummary;
use App\Modules\Inventory\Enums\AdjustmentReason;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validazione della rettifica inventariale della sede.
 *
 * - article_id: articolo esistente (letto con il contratto ArticleDirectory), anche
 *   disattivato: la merce in sede si conta comunque;
 * - counted_quantity: quantità contata, zero o più, nei decimali dell'unità di misura;
 * - reason: causale (AdjustmentReason);
 * - note: facoltativa, obbligatoria con la causale "other".
 */
class StockAdjustmentRequest extends FormRequest
{
    /**
     * Articolo della rettifica, letto una sola volta per le regole che ne dipendono.
     */
    private ?ArticleSummary $resolvedArticle = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $article = $this->article();

        return [
            'article_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) use ($article) {
                    if ($article === null) {
                        $fail(__('inventory.article_not_found'));
                    }
                },
            ],
            'counted_quantity' => [
                'required',
                'numeric',
                'gte:0',
                'max:999999999',
                ...($article !== null ? [new QuantityForUnit($article->decimals)] : []),
            ],
            'reason' => ['required', Rule::enum(AdjustmentReason::class)],
            'note' => ['nullable', 'string', 'max:500', 'required_if:reason,'.AdjustmentReason::Other->value],
        ];
    }

    /**
     * Articolo indicato da article_id, null se non esiste.
     */
    public function article(): ?ArticleSummary
    {
        return $this->resolvedArticle ??= app(ArticleDirectory::class)->find($this->integer('article_id'));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'article_id' => __('inventory.attributes.article'),
            'counted_quantity' => __('inventory.attributes.counted_quantity'),
            'reason' => __('inventory.attributes.reason'),
            'note' => __('inventory.attributes.note'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['note.required_if' => __('inventory.note_required')];
    }
}

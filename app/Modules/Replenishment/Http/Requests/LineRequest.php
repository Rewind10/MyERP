<?php

namespace App\Modules\Replenishment\Http\Requests;

use App\Core\Validation\QuantityForUnit;
use App\Modules\Catalog\Contracts\ArticleDirectory;
use App\Modules\Catalog\Data\ArticleSummary;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use App\Modules\Replenishment\Models\ReplenishmentOrderLine;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validazione delle righe della bozza.
 *
 * Creazione: article_id (articolo assegnato all'agent e attivo, una sola volta per ordine)
 * e quantity. Modifica: solo quantity. La quantità è maggiore di zero e rispetta i
 * decimali dell'unità di misura; il doppio limite si verifica all'invio, intanto il
 * dettaglio dell'ordine mostra quanto è ancora ordinabile.
 */
class LineRequest extends FormRequest
{
    /**
     * Articolo della riga, letto una sola volta per le regole che ne dipendono.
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
        $quantity = [
            'required',
            'numeric',
            'gt:0',
            'max:999999999',
            ...($article !== null ? [new QuantityForUnit($article->decimals)] : []),
        ];

        if ($this->route('line') !== null) {
            return ['quantity' => $quantity];
        }

        /** @var ReplenishmentOrder $order */
        $order = $this->route('order');

        return [
            'article_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) use ($article, $order) {
                    $assigned = app(ArticleDirectory::class)->assignedTo($order->agent_id);
                    if ($article === null || ! $article->isActive || ! isset($assigned[$article->id])) {
                        $fail(__('replenishment.article_not_orderable'));
                    }
                },
                Rule::unique('replenishment_order_lines', 'article_id')->where('order_id', $order->id),
            ],
            'quantity' => $quantity,
        ];
    }

    /**
     * Articolo della riga: quello della riga in modifica o quello indicato da article_id.
     */
    public function article(): ?ArticleSummary
    {
        if ($this->resolvedArticle !== null) {
            return $this->resolvedArticle;
        }

        /** @var ReplenishmentOrderLine|null $line */
        $line = $this->route('line');
        $articleId = $line !== null ? $line->article_id : $this->integer('article_id');

        return $this->resolvedArticle = app(ArticleDirectory::class)->find($articleId);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'article_id' => __('replenishment.attributes.article'),
            'quantity' => __('replenishment.attributes.quantity'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['article_id.unique' => __('replenishment.article_already_in_order')];
    }
}

<?php

namespace App\Modules\Fulfillment\Http\Requests;

use App\Core\Support\Quantity;
use App\Core\Validation\QuantityForUnit;
use App\Modules\Catalog\Contracts\ArticleDirectory;
use App\Modules\Catalog\Data\ArticleSummary;
use App\Modules\Fulfillment\Models\PickingOrder;
use App\Modules\Fulfillment\Models\PickingOrderLine;
use App\Modules\Fulfillment\Services\PickingLimits;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validazione delle righe della bozza di prelievo.
 *
 * Creazione: article_id (articolo con disponibile nella giacenza dell'agent, anche se non
 * più assegnato, una sola volta per ordine) e quantity. Modifica: solo quantity. La
 * quantità è maggiore di zero e rispetta i decimali dell'unità di misura; il limite del
 * disponibile si verifica all'invio, intanto il dettaglio lo mostra per ogni riga.
 */
class PickingLineRequest extends FormRequest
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

        /** @var PickingOrder $order */
        $order = $this->route('picking');

        return [
            'article_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) use ($article, $order) {
                    $available = $article !== null
                        ? app(PickingLimits::class)->availableFor($order->agent_id, [$article->id])[$article->id]
                        : '0';
                    if (Quantity::toThousandths($available) <= 0) {
                        $fail(__('fulfillment.article_not_available'));
                    }
                },
                Rule::unique('picking_order_lines', 'article_id')->where('order_id', $order->id),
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

        /** @var PickingOrderLine|null $line */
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
            'article_id' => __('orders.attributes.article'),
            'quantity' => __('orders.attributes.quantity'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['article_id.unique' => __('fulfillment.article_already_in_order')];
    }
}

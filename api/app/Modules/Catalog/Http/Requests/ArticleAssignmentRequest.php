<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Models\Article;
use App\Modules\Catalog\Models\ArticleAssignment;
use App\Modules\Catalog\Rules\QuantityForUnit;
use App\Modules\Identity\Contracts\UserDirectory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validazione di creazione e modifica di un'assegnazione.
 *
 * Creazione: article_id (articolo attivo), agent_id (agent attivo, verificato con il
 * contratto UserDirectory del modulo Identity), max_stock; la coppia articolo + agent
 * deve essere nuova. Modifica: solo max_stock.
 *
 * max_stock è maggiore di zero e rispetta i decimali dell'unità di misura dell'articolo.
 */
class ArticleAssignmentRequest extends FormRequest
{
    /**
     * Articolo dell'assegnazione, letto una sola volta per le regole che ne dipendono.
     */
    private ?Article $resolvedArticle = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var ArticleAssignment|null $assignment */
        $assignment = $this->route('assignment');
        $article = $this->article();
        $quantity = $article !== null ? [new QuantityForUnit($article->unit->decimals)] : [];

        if ($assignment !== null) {
            return ['max_stock' => ['required', 'numeric', 'gt:0', 'max:999999999', ...$quantity]];
        }

        return [
            'article_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) use ($article) {
                    if ($article === null || ! $article->is_active) {
                        $fail(__('catalog.article_not_active'));
                    }
                },
            ],
            'agent_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (! app(UserDirectory::class)->isActiveAgent((int) $value)) {
                        $fail(__('catalog.agent_not_active'));
                    }
                },
                Rule::unique('article_assignments', 'agent_id')->where('article_id', (int) $this->input('article_id')),
            ],
            'max_stock' => ['required', 'numeric', 'gt:0', 'max:999999999', ...$quantity],
        ];
    }

    /**
     * Articolo a cui si riferisce la richiesta: quello dell'assegnazione in modifica
     * o quello indicato da article_id in creazione.
     */
    public function article(): ?Article
    {
        if ($this->resolvedArticle !== null) {
            return $this->resolvedArticle;
        }

        /** @var ArticleAssignment|null $assignment */
        $assignment = $this->route('assignment');
        $articleId = $assignment !== null ? $assignment->article_id : $this->integer('article_id');

        return $this->resolvedArticle = Article::query()->find($articleId);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'article_id' => __('catalog.attributes.article'),
            'agent_id' => __('catalog.attributes.agent'),
            'max_stock' => __('catalog.attributes.max_stock'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['agent_id.unique' => __('catalog.already_assigned')];
    }
}

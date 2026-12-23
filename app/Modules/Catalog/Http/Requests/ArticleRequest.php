<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Models\Article;
use App\Modules\Catalog\Rules\ValidEan13;
use App\Modules\Inventory\Contracts\StockDirectory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Validazione di creazione e modifica di un articolo.
 *
 * - sku: codice univoco, in maiuscolo (lettere, numeri e trattini);
 * - category_id e unit_id: devono essere attive, salvo che siano quelle già
 *   dell'articolo (una categoria disattivata resta sugli articoli che la usano);
 * - unit_id: non modificabile se l'articolo è assegnato ad almeno un agent o ha movimenti
 *   di magazzino, perché massimi e giacenze registrati seguono i decimali dell'unità attuale;
 * - barcode: facoltativo, EAN-13 valido e univoco.
 */
class ArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalizza codice e codice a barre prima della validazione.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('sku'))) {
            $this->merge(['sku' => mb_strtoupper(trim($this->input('sku')))]);
        }
        if (is_string($this->input('barcode'))) {
            $barcode = preg_replace('/\s+/', '', $this->input('barcode'));
            $this->merge(['barcode' => $barcode === '' ? null : $barcode]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Article|null $article */
        $article = $this->route('article');

        return [
            'sku' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9-]+$/', Rule::unique('articles', 'sku')->ignore($article?->id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['required', 'integer', $this->activeOrCurrent('categories', $article?->category_id)],
            'unit_id' => [
                'required',
                'integer',
                $this->activeOrCurrent('units', $article?->unit_id),
                function (string $attribute, mixed $value, Closure $fail) use ($article) {
                    if ($article !== null && (int) $value !== $article->unit_id
                        && ($article->assignments()->exists() || app(StockDirectory::class)->hasMovements($article->id))) {
                        $fail(__('catalog.article_unit_locked'));
                    }
                },
            ],
            'barcode' => ['nullable', 'string', new ValidEan13, Rule::unique('articles', 'barcode')->ignore($article?->id)],
        ];
    }

    /**
     * Regola "esiste ed è attiva, oppure è il valore attuale dell'articolo".
     */
    private function activeOrCurrent(string $table, ?int $currentId): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($table, $currentId) {
            if ((int) $value === $currentId) {
                return;
            }
            $active = DB::table($table)
                ->where('id', (int) $value)
                ->where('is_active', true)
                ->exists();
            if (! $active) {
                $fail(__('catalog.not_active', ['attribute' => $this->attributes()[$attribute] ?? $attribute]));
            }
        };
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'sku' => __('catalog.attributes.sku'),
            'name' => __('catalog.attributes.name'),
            'description' => __('catalog.attributes.description'),
            'category_id' => __('catalog.attributes.category'),
            'unit_id' => __('catalog.attributes.unit'),
            'barcode' => __('catalog.attributes.barcode'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['sku.regex' => __('catalog.sku_format')];
    }
}

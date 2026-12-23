<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Models\Unit;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validazione di creazione e modifica di un'unità di misura.
 *
 * - code: sigla univoca, convertita in maiuscolo;
 * - decimals: da 0 a 3, e non modificabile se l'unità è già usata da un articolo
 *   (le quantità già registrate potrebbero non rispettare la nuova regola).
 */
class UnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalizza la sigla prima della validazione.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => mb_strtoupper(trim($this->input('code')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Unit|null $unit */
        $unit = $this->route('unit');

        return [
            'code' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9]+$/', Rule::unique('units', 'code')->ignore($unit?->id)],
            'name' => ['required', 'string', 'max:50'],
            'decimals' => [
                'required',
                'integer',
                'between:0,'.Unit::MAX_DECIMALS,
                function (string $attribute, mixed $value, Closure $fail) use ($unit) {
                    if ($unit !== null && (int) $value !== $unit->decimals && $unit->articles()->exists()) {
                        $fail(__('catalog.unit_decimals_locked'));
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => __('catalog.attributes.code'),
            'name' => __('catalog.attributes.name'),
            'decimals' => __('catalog.attributes.decimals'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['code.regex' => __('catalog.unit_code_format')];
    }
}

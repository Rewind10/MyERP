<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Modules\Inventory\Models\Warehouse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validazione di creazione e modifica di un magazzino.
 *
 * Codice e provincia vengono portati in maiuscolo prima della validazione.
 */
class WarehouseRequest extends FormRequest
{
    /**
     * L'autorizzazione è applicata dalla rotta (can:manage-warehouses).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalizza codice e provincia.
     */
    protected function prepareForValidation(): void
    {
        foreach (['code', 'province'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => mb_strtoupper(trim($this->input($field)))]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Warehouse|null $warehouse */
        $warehouse = $this->route('warehouse');

        return [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/', Rule::unique('warehouses', 'code')->ignore($warehouse?->id)],
            'name' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:80'],
            'province' => ['required', 'string', 'size:2', 'alpha'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => __('inventory.attributes.code'),
            'name' => __('inventory.attributes.name'),
            'address' => __('inventory.attributes.address'),
            'city' => __('inventory.attributes.city'),
            'province' => __('inventory.attributes.province'),
        ];
    }

    /**
     * Messaggio specifico per il formato del codice.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['code.regex' => __('inventory.code_format')];
    }
}

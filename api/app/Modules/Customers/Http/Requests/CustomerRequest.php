<?php

namespace App\Modules\Customers\Http\Requests;

use App\Modules\Customers\Rules\ValidPartitaIva;
use App\Modules\Customers\Support\PartitaIva;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validazione di creazione e modifica di un customer.
 *
 * - vat_number: partita IVA italiana valida e univoca. Il messaggio di duplicato non
 *   rivela nulla del customer esistente (potrebbe essere di un altro agent): invita
 *   a chiedere l'associazione alla sede;
 * - postal_code: 5 cifre; province: sigla di 2 lettere in maiuscolo;
 * - email, telefono e note facoltativi.
 *
 * L'autorizzazione è nel controller (permessi sulle rotte e visibilità del customer).
 */
class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalizza partita IVA, provincia ed email prima della validazione.
     */
    protected function prepareForValidation(): void
    {
        $merge = [];
        if (is_string($this->input('vat_number'))) {
            $merge['vat_number'] = PartitaIva::normalize($this->input('vat_number'));
        }
        if (is_string($this->input('province'))) {
            $merge['province'] = mb_strtoupper(trim($this->input('province')));
        }
        if (is_string($this->input('email'))) {
            $email = mb_strtolower(trim($this->input('email')));
            $merge['email'] = $email === '' ? null : $email;
        }
        $this->merge($merge);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Id del customer in modifica (le rotte non usano il binding implicito: la
        // visibilità del customer è verificata nel controller).
        $customerId = $this->route('customer');
        $ignoreId = is_numeric($customerId) ? (int) $customerId : null;

        return [
            'business_name' => ['required', 'string', 'max:150'],
            'vat_number' => [
                'required',
                'string',
                new ValidPartitaIva,
                Rule::unique('customers', 'vat_number')->ignore($ignoreId),
            ],
            'address' => ['required', 'string', 'max:150'],
            'postal_code' => ['required', 'string', 'regex:/^\d{5}$/'],
            'city' => ['required', 'string', 'max:80'],
            'province' => ['required', 'string', 'size:2', 'alpha'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9 +().\/-]+$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'business_name' => __('customers.attributes.business_name'),
            'vat_number' => __('customers.attributes.vat_number'),
            'address' => __('customers.attributes.address'),
            'postal_code' => __('customers.attributes.postal_code'),
            'city' => __('customers.attributes.city'),
            'province' => __('customers.attributes.province'),
            'email' => __('customers.attributes.email'),
            'phone' => __('customers.attributes.phone'),
            'notes' => __('customers.attributes.notes'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vat_number.unique' => __('customers.vat_duplicate'),
            'postal_code.regex' => __('customers.postal_code_format'),
            'phone.regex' => __('customers.phone_format'),
        ];
    }
}

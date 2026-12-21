<?php

namespace App\Modules\Customers\Http\Requests;

use App\Modules\Identity\Contracts\UserDirectory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validazione dell'associazione di un agent a un customer (solo admin):
 * l'utente deve essere un agent attivo e non già associato al customer.
 */
class CustomerAgentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'agent_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (! app(UserDirectory::class)->isActiveAgent((int) $value)) {
                        $fail(__('customers.agent_not_active'));
                    }
                },
                Rule::unique('customer_agent', 'agent_id')->where('customer_id', (int) $this->route('customer')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['agent_id' => __('customers.attributes.agent')];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['agent_id.unique' => __('customers.already_associated')];
    }
}

<?php

namespace App\Modules\Fulfillment\Http\Requests;

use App\Modules\Customers\Contracts\CustomerDirectory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validazione della bozza di prelievo (creazione e modifica): cliente di destinazione
 * (attivo e associato all'agent, verificato con il contratto CustomerDirectory) e note
 * facoltative.
 */
class PickingOrderRequest extends FormRequest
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
            'customer_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) {
                    $agentId = (int) $this->user()?->getAuthIdentifier();
                    if (! app(CustomerDirectory::class)->isActiveCustomerOf((int) $value, $agentId)) {
                        $fail(__('fulfillment.customer_not_available'));
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Note ripulite dagli spazi, null se vuote.
     */
    public function notes(): ?string
    {
        $notes = trim((string) $this->validated('notes'));

        return $notes !== '' ? $notes : null;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'customer_id' => __('fulfillment.attributes.customer'),
            'notes' => __('orders.attributes.notes'),
        ];
    }
}

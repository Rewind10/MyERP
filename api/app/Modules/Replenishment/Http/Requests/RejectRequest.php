<?php

namespace App\Modules\Replenishment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Rifiuto di un ordine: motivo facoltativo, al massimo 500 caratteri.
 */
class RejectRequest extends FormRequest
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
        return ['reason' => ['nullable', 'string', 'max:500']];
    }

    /**
     * Motivo ripulito dagli spazi, null se vuoto.
     */
    public function reason(): ?string
    {
        $reason = trim((string) $this->validated('reason'));

        return $reason !== '' ? $reason : null;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => __('replenishment.attributes.reason')];
    }
}

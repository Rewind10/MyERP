<?php

namespace App\Modules\Replenishment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Note dell'agent sulla bozza (facoltative, al massimo 1000 caratteri).
 */
class OrderNotesRequest extends FormRequest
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
        return ['notes' => ['nullable', 'string', 'max:1000']];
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
        return ['notes' => __('replenishment.attributes.notes')];
    }
}

<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Validazione del cambio password.
 *
 * - current_password: la password attuale (anche quella temporanea), verificata
 *   con la guardia sanctum;
 * - password: almeno 10 caratteri con maiuscole, minuscole e numeri, diversa
 *   dalla attuale, ripetuta in password_confirmation.
 */
class ChangePasswordRequest extends FormRequest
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
            'current_password' => ['required', 'string', 'current_password:sanctum'],
            'password' => [
                'required',
                'string',
                'confirmed',
                'different:current_password',
                Password::min(10)->letters()->mixedCase()->numbers(),
            ],
        ];
    }
}

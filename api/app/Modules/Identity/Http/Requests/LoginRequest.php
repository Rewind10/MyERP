<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validazione della richiesta di login.
 */
class LoginRequest extends FormRequest
{
    /**
     * Il login è pubblico: nessuna autorizzazione preliminare.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Regole di validazione.
     *
     * La lunghezza massima della password limita il costo del calcolo bcrypt
     * su input molto lunghi.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }
}

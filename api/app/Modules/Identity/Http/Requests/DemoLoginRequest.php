<?php

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validazione di POST /api/v1/auth/demo-login: ruolo dell'account demo.
 * Il super admin non è mai accettato.
 */
class DemoLoginRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::enum(UserRole::class)->except([UserRole::Su])],
        ];
    }

    /**
     * Ruolo richiesto.
     */
    public function role(): UserRole
    {
        return UserRole::from((string) $this->validated('role'));
    }
}

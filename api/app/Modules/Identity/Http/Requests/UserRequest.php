<?php

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Enums\UserRole;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Policies\UserPolicy;
use App\Modules\Inventory\Contracts\WarehouseDirectory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validazione di creazione e modifica di un utente.
 *
 * - role: solo tra i ruoli che chi agisce può gestire (UserPolicy);
 * - warehouse_id: obbligatorio per agent e operator, vietato per gli altri ruoli,
 *   e deve essere un magazzino attivo (verificato tramite il contratto di Inventory);
 * - email: univoca, ignorando l'utente stesso in modifica.
 */
class UserRequest extends FormRequest
{
    /**
     * L'autorizzazione è verificata dal controller con la Policy.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalizza l'email prima della validazione (spazi e maiuscole).
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $actor */
        $actor = $this->user();
        /** @var User|null $target */
        $target = $this->route('user');

        $roles = array_map(fn (UserRole $role) => $role->value, UserPolicy::manageableRoles($actor));
        $warehouseRoles = [UserRole::Agent->value, UserRole::Operator->value];

        return [
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target?->id)],
            'role' => ['required', 'string', Rule::in($roles)],
            'warehouse_id' => [
                Rule::requiredIf(fn () => in_array($this->input('role'), $warehouseRoles, true)),
                Rule::prohibitedIf(fn () => ! in_array($this->input('role'), $warehouseRoles, true)),
                'nullable',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($value !== null && ! app(WarehouseDirectory::class)->isActive((int) $value)) {
                        $fail(__('identity.warehouse_not_active'));
                    }
                },
            ],
        ];
    }

    /**
     * Nomi dei campi nei messaggi di validazione.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'first_name' => __('identity.attributes.first_name'),
            'last_name' => __('identity.attributes.last_name'),
            'role' => __('identity.attributes.role'),
            'warehouse_id' => __('identity.attributes.warehouse'),
        ];
    }
}

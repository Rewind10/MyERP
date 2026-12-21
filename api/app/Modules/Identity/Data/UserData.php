<?php

namespace App\Modules\Identity\Data;

use App\Modules\Identity\Enums\UserRole;

/**
 * Dati validati per creare o modificare un utente (account + profilo).
 */
final readonly class UserData
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $email,
        public UserRole $role,
        public ?int $warehouseId,
    ) {}

    /**
     * Crea i dati dall'array validato della richiesta.
     *
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            firstName: (string) $validated['first_name'],
            lastName: (string) $validated['last_name'],
            email: (string) $validated['email'],
            role: UserRole::from((string) $validated['role']),
            warehouseId: isset($validated['warehouse_id']) ? (int) $validated['warehouse_id'] : null,
        );
    }
}

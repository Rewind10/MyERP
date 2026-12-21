<?php

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rappresentazione pubblica di un utente nelle risposte delle API.
 *
 * Elenca esplicitamente i campi esposti: password e altri dati interni non possono
 * finire nella risposta per errore. Il nome del magazzino non è letto qui (sarebbe
 * una query per utente): lo fornisce chi crea la risorsa con withWarehouseName().
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Nome del magazzino dell'utente, se noto.
     */
    private ?string $warehouseName = null;

    /**
     * Imposta il nome del magazzino da mostrare.
     */
    public function withWarehouseName(?string $name): static
    {
        $this->warehouseName = $name;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $warehouseId = $this->profile?->warehouse_id;

        return [
            'id' => $this->id,
            'first_name' => $this->profile?->first_name,
            'last_name' => $this->profile?->last_name,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'is_active' => $this->is_active,
            'must_change_password' => $this->must_change_password,
            'warehouse' => $warehouseId !== null ? ['id' => $warehouseId, 'name' => $this->warehouseName] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

<?php

namespace App\Modules\Customers\Http\Resources;

use App\Modules\Customers\Models\Customer;
use App\Modules\Identity\Data\AgentSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rappresentazione di un customer.
 *
 * - `agents_count` compare negli elenchi (conteggio calcolato dalla query);
 * - `agents` (agent associati, con il loro magazzino) compare nel dettaglio per l'admin:
 *   i dati vengono da altri moduli e li fornisce il controller con withAgents().
 *
 * @mixin Customer
 */
class CustomerResource extends JsonResource
{
    /**
     * Agent associati con il nome del magazzino; null se non vanno mostrati.
     *
     * @var list<array{agent: AgentSummary, warehouse_name: string|null}>|null
     */
    private ?array $agents = null;

    /**
     * Imposta gli agent associati da includere nella risposta.
     *
     * @param  list<array{agent: AgentSummary, warehouse_name: string|null}>  $agents
     */
    public function withAgents(array $agents): static
    {
        $this->agents = $agents;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'business_name' => $this->business_name,
            'vat_number' => $this->vat_number,
            'address' => $this->address,
            'postal_code' => $this->postal_code,
            'city' => $this->city,
            'province' => $this->province,
            'email' => $this->email,
            'phone' => $this->phone,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'agents_count' => $this->whenHas('agents_count'),
            'agents' => $this->when($this->agents !== null, fn () => array_map(fn (array $row) => [
                'id' => $row['agent']->id,
                'name' => $row['agent']->name,
                'is_active' => $row['agent']->isActive,
                'warehouse' => $row['agent']->warehouseId !== null
                    ? ['id' => $row['agent']->warehouseId, 'name' => $row['warehouse_name']]
                    : null,
            ], $this->agents ?? [])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

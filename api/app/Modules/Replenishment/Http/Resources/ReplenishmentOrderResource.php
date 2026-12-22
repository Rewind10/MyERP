<?php

namespace App\Modules\Replenishment\Http\Resources;

use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use App\Modules\Replenishment\Http\Support\OrderAccess;
use App\Modules\Replenishment\Http\Support\OrderRelations;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use App\Modules\Replenishment\Models\ReplenishmentOrderLine;
use App\Modules\Replenishment\Models\ReplenishmentStatusChange;
use App\Modules\Replenishment\Services\ReplenishmentLimits;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rappresentazione di un ordine di rifornimento.
 *
 * Sempre: numero, stato, agent, hub, note, motivo del rifiuto, numero di righe, date dei
 * passaggi e azioni consentite all'utente (OrderAccess::actions).
 * Nel dettaglio (withDetail): righe con l'articolo e, finché l'ordine è in bozza o inviato,
 * i limiti di ciascuna riga (quanto è ancora ordinabile); storico dei cambi di stato.
 *
 * I dati di altri moduli li fornisce chi crea la risorsa con withRelations()
 * (ReplenishmentOrderCollection per gli elenchi); per il dettaglio si leggono qui.
 *
 * @mixin ReplenishmentOrder
 */
class ReplenishmentOrderResource extends JsonResource
{
    private ?OrderRelations $relations = null;

    private bool $detail = false;

    /**
     * Imposta i dati letti tramite i contratti degli altri moduli.
     */
    public function withRelations(OrderRelations $relations): static
    {
        $this->relations = $relations;

        return $this;
    }

    /**
     * Include righe, limiti e storico (dettaglio dell'ordine).
     */
    public function withDetail(): static
    {
        $this->detail = true;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $relations = $this->relations ?? $this->loadRelations();

        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status->value,
            'agent' => $relations->user($this->agent_id),
            'warehouse' => $relations->warehouse($this->warehouse_id),
            'notes' => $this->notes,
            'rejection_reason' => $this->rejection_reason,
            'lines_count' => $this->linesCount(),
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'accepted_at' => $this->accepted_at?->toIso8601String(),
            'rejected_at' => $this->rejected_at?->toIso8601String(),
            'shipped_at' => $this->shipped_at?->toIso8601String(),
            'received_at' => $this->received_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'actions' => OrderAccess::actions($this->resource, $request->user()),
            ...($this->detail ? $this->detailFields($relations) : []),
        ];
    }

    /**
     * Numero di righe: dal conteggio degli elenchi (withCount) o dalle righe caricate.
     * Il conteggio si legge dagli attributi: con Eloquent in modalità strict leggere un
     * attributo assente solleverebbe un errore.
     */
    private function linesCount(): ?int
    {
        $attributes = $this->resource->getAttributes();
        if (array_key_exists('lines_count', $attributes)) {
            return (int) $attributes['lines_count'];
        }

        return $this->relationLoaded('lines') ? $this->lines->count() : null;
    }

    /**
     * Righe (con i limiti finché l'ordine non è deciso) e storico.
     *
     * @return array<string, mixed>
     */
    private function detailFields(OrderRelations $relations): array
    {
        $withLimits = in_array($this->status, [ReplenishmentStatus::Draft, ReplenishmentStatus::Submitted], true);
        $limits = $withLimits
            ? app(ReplenishmentLimits::class)->forAgent($this->agent_id, array_keys($this->resource->quantities()), $this->id)
            : [];

        return [
            'lines' => $this->lines->map(fn (ReplenishmentOrderLine $line) => [
                'id' => $line->id,
                'article' => $relations->article($line->article_id),
                'quantity' => $line->quantity,
                'limit' => ($limits[$line->article_id] ?? null)?->toArray(),
            ])->all(),
            'history' => $this->statusChanges->map(fn (ReplenishmentStatusChange $change) => [
                'from' => $change->from_status?->value,
                'to' => $change->to_status->value,
                'user' => $relations->user($change->user_id),
                'note' => $change->note,
                'created_at' => $change->created_at->toIso8601String(),
            ])->all(),
        ];
    }

    /**
     * Dati di altri moduli per il singolo ordine (agent, autori dello storico, hub, articoli).
     */
    private function loadRelations(): OrderRelations
    {
        $userIds = [$this->agent_id];
        $articleIds = [];
        if ($this->detail) {
            $userIds = [...$userIds, ...$this->statusChanges->pluck('user_id')->all()];
            $articleIds = $this->lines->pluck('article_id')->all();
        }

        return OrderRelations::load($userIds, [$this->warehouse_id], $articleIds);
    }
}

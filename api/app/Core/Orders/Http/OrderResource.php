<?php

namespace App\Core\Orders\Http;

use App\Core\Orders\Models\OrderDocument;
use App\Core\Orders\Models\OrderLine;
use App\Core\Orders\Models\OrderStatusChange;
use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Base della rappresentazione di un ordine (di ogni tipo).
 *
 * Sempre: numero, stato, agent, hub, note, motivo del rifiuto, numero di righe, date dei
 * passaggi (dateFields) e azioni consentite all'utente (actions), più i campi propri del
 * tipo di ordine (extraFields).
 * Nel dettaglio (withDetail): righe con l'articolo e l'eventuale limite (lineLimits) e
 * storico dei cambi di stato.
 *
 * I dati di altri moduli li fornisce chi crea la risorsa con withRelations() (la collection
 * per gli elenchi); per il singolo ordine si leggono qui.
 *
 * @mixin OrderDocument
 */
abstract class OrderResource extends JsonResource
{
    private ?OrderRelations $relations = null;

    private bool $detail = false;

    /**
     * Colonne con le date dei passaggi, restituite con lo stesso nome.
     *
     * @return list<string>
     */
    abstract protected function dateFields(): array;

    /**
     * Azioni che l'utente può eseguire sull'ordine nello stato attuale.
     *
     * @return list<string>
     */
    abstract protected function actions(Request $request): array;

    /**
     * Campi propri del tipo di ordine (es. cliente di destinazione).
     *
     * @return array<string, mixed>
     */
    protected function extraFields(Request $request): array
    {
        return [];
    }

    /**
     * Limiti delle righe per id dell'articolo, mostrati nel dettaglio finché servono.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function lineLimits(): array
    {
        return [];
    }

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
        /** @var OrderDocument $order */
        $order = $this->resource;
        $relations = $this->relations ?? $this->loadRelations($order);

        $dates = [];
        foreach ($this->dateFields() as $field) {
            $value = $order->getAttribute($field);
            $dates[$field] = $value?->toIso8601String();
        }

        return [
            'id' => $order->id,
            'number' => $order->number,
            'status' => $order->status instanceof BackedEnum ? $order->status->value : null,
            'agent' => $relations->user($order->agent_id),
            'warehouse' => $relations->warehouse($order->warehouse_id),
            ...$this->extraFields($request),
            'notes' => $order->notes,
            'rejection_reason' => $order->rejection_reason,
            'lines_count' => $this->linesCount($order),
            ...$dates,
            'created_at' => $order->created_at?->toIso8601String(),
            'updated_at' => $order->updated_at?->toIso8601String(),
            'actions' => $this->actions($request),
            ...($this->detail ? $this->detailFields($order, $relations) : []),
        ];
    }

    /**
     * Numero di righe: dal conteggio degli elenchi (withCount) o dalle righe caricate.
     * Il conteggio si legge dagli attributi: con Eloquent in modalità strict leggere un
     * attributo assente solleverebbe un errore.
     */
    private function linesCount(OrderDocument $order): ?int
    {
        $attributes = $order->getAttributes();
        if (array_key_exists('lines_count', $attributes)) {
            return (int) $attributes['lines_count'];
        }

        return $order->relationLoaded('lines') ? $order->lines->count() : null;
    }

    /**
     * Righe (con l'eventuale limite) e storico.
     *
     * @return array<string, mixed>
     */
    private function detailFields(OrderDocument $order, OrderRelations $relations): array
    {
        $limits = $this->lineLimits();

        return [
            'lines' => $order->lines->map(fn (OrderLine $line) => [
                'id' => $line->id,
                'article' => $relations->article($line->article_id),
                'quantity' => $line->quantity,
                'limit' => $limits[$line->article_id] ?? null,
            ])->all(),
            'history' => $order->statusChanges->map(fn (OrderStatusChange $change) => [
                'from' => $change->from_status instanceof BackedEnum ? $change->from_status->value : null,
                'to' => $change->to_status instanceof BackedEnum ? $change->to_status->value : null,
                'user' => $relations->user($change->user_id),
                'note' => $change->note,
                'created_at' => $change->created_at->toIso8601String(),
            ])->all(),
        ];
    }

    /**
     * Dati di altri moduli per il singolo ordine (agent, autori dello storico, hub, articoli).
     */
    private function loadRelations(OrderDocument $order): OrderRelations
    {
        $userIds = [$order->agent_id];
        $articleIds = [];
        if ($this->detail) {
            $userIds = [...$userIds, ...$order->statusChanges->pluck('user_id')->all()];
            $articleIds = $order->lines->pluck('article_id')->all();
        }

        return OrderRelations::load($userIds, [$order->warehouse_id], $articleIds);
    }
}

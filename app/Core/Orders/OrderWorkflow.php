<?php

namespace App\Core\Orders;

use App\Core\Orders\Exceptions\InvalidTransitionException;
use App\Core\Orders\Models\OrderDocument;

/**
 * Parti comuni ai flussi degli ordini (ADR 0007, 0008), usate dalle Actions di ogni tipo
 * di ordine: blocco dell'ordine con verifica del passaggio, numerazione per anno,
 * aggiornamento di stato e data, storico ed evento di dominio (inviato dopo il commit).
 */
class OrderWorkflow
{
    /**
     * Blocca l'ordine per l'aggiornamento (con le righe) e verifica che il passaggio sia
     * consentito. Va chiamato dentro la transazione dell'Action, prima di ogni altra
     * modifica: due richieste contemporanee sullo stesso ordine si eseguono una dopo
     * l'altra e la seconda trova lo stato già cambiato.
     *
     * @template TOrder of OrderDocument
     *
     * @param  TOrder  $order
     * @return TOrder
     *
     * @throws InvalidTransitionException se il passaggio non è consentito
     */
    public function lockFor(OrderDocument $order, OrderStatus $to): OrderDocument
    {
        /** @var TOrder $locked */
        $locked = $order->newQuery()->with('lines')->lockForUpdate()->findOrFail($order->getKey());

        if (! $locked->status->canTransitionTo($to)) {
            throw new InvalidTransitionException($locked->status, $to);
        }

        return $locked;
    }

    /**
     * Esegue il passaggio: stato, data del passaggio e altri attributi, storico ed evento.
     *
     * @template TOrder of OrderDocument
     *
     * @param  TOrder  $order
     * @param  array<string, mixed>  $attributes  altri attributi da salvare (es. motivo del rifiuto)
     * @return TOrder
     */
    public function transition(
        OrderDocument $order,
        OrderStatus $to,
        ?int $userId,
        ?string $note = null,
        array $attributes = [],
    ): OrderDocument {
        $from = $order->status;
        $column = $to->timestampColumn();

        $order->update([...$attributes, 'status' => $to, ...($column !== null ? [$column => now()] : [])]);
        $this->record($order, $from, $to, $userId, $note);

        $event = $order->domainEvent($to, $userId);
        if ($event !== null) {
            event($event);
        }

        return $order;
    }

    /**
     * Registra un cambio di stato nello storico dell'ordine (anche la creazione della
     * bozza, con stato precedente vuoto).
     */
    public function record(OrderDocument $order, ?OrderStatus $from, OrderStatus $to, ?int $userId, ?string $note = null): void
    {
        $order->statusChanges()->create([
            'from_status' => $from,
            'to_status' => $to,
            'user_id' => $userId,
            'note' => $note,
        ]);
    }

    /**
     * Prossimo numero leggibile dell'anno (es. RIF-2026-00001), come attributi da salvare
     * con l'invio. Le righe dell'anno vengono bloccate: due invii contemporanei non
     * ottengono lo stesso numero (l'indice univoco year + sequence fa comunque da garanzia).
     *
     * @return array{year: int, sequence: int, number: string}
     */
    public function nextNumber(OrderDocument $order): array
    {
        $year = (int) now()->format('Y');
        $last = $order->newQuery()->where('year', $year)->lockForUpdate()->max('sequence');
        $sequence = (int) $last + 1;

        return [
            'year' => $year,
            'sequence' => $sequence,
            'number' => sprintf('%s-%d-%05d', $order::numberPrefix(), $year, $sequence),
        ];
    }
}

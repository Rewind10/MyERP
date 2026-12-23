<?php

namespace App\Core\Orders\Models;

use App\Core\Orders\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Base dei documenti d'ordine (rifornimento, prelievo), con le colonne comuni:
 * numero per anno (year, sequence, number), agent e suo hub, stato, note, motivo
 * del rifiuto. Ogni tipo di ordine ha le proprie tabelle, i propri stati e le proprie
 * date dei passaggi; qui stanno solo le regole condivise (OrderWorkflow, OrderDrafts).
 *
 * Una sola bozza per agent: le tabelle hanno la colonna calcolata draft_agent_key con
 * indice univoco (vale l'agent solo per le bozze).
 *
 * @property int $id
 * @property int|null $year
 * @property int|null $sequence
 * @property string|null $number
 * @property int $agent_id
 * @property int $warehouse_id
 * @property OrderStatus $status
 * @property string|null $notes
 * @property string|null $rejection_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
abstract class OrderDocument extends Model
{
    /**
     * Prefisso del numero leggibile (es. "RIF" per RIF-2026-00001).
     */
    abstract public static function numberPrefix(): string;

    /**
     * Stato iniziale (bozza) del tipo di ordine.
     */
    abstract public static function draftStatus(): OrderStatus;

    /**
     * Tipo di riferimento usato nei movimenti di magazzino causati dall'ordine.
     */
    abstract public static function referenceType(): string;

    /**
     * Evento di dominio da emettere dopo il passaggio allo stato indicato (ADR 0008),
     * null se il passaggio non ne ha.
     */
    abstract public function domainEvent(OrderStatus $to, ?int $userId): ?object;

    /**
     * Righe dell'ordine, in ordine di inserimento. Il tipo è covariante: ogni tipo di ordine
     * restituisce le proprie righe (sottoclassi di OrderLine).
     *
     * @return HasMany<covariant OrderLine, covariant OrderDocument>
     */
    abstract public function lines(): HasMany;

    /**
     * Storico dei cambi di stato, dal più vecchio (tipo covariante come per le righe).
     *
     * @return HasMany<covariant OrderStatusChange, covariant OrderDocument>
     */
    abstract public function statusChanges(): HasMany;

    /**
     * Quantità delle righe per id dell'articolo (per le operazioni di magazzino).
     *
     * @return array<int, string>
     */
    public function quantities(): array
    {
        return $this->lines->mapWithKeys(fn (OrderLine $line) => [$line->article_id => $line->quantity])->all();
    }
}

<?php

namespace App\Modules\Inventory\Enums;

/**
 * Tipi di movimento di magazzino (ADR 0006). Il valore stringa è quello salvato nella
 * colonna stock_movements.type e restituito dalle API.
 *
 * I tipi legati agli ordini di prelievo si aggiungono con il passo 6.
 */
enum StockMovementType: string
{
    /** Giacenza iniziale caricata con i dati di esempio. */
    case InitialLoad = 'initial_load';

    /** Rettifica inventariale della sede, registrata dall'admin. */
    case Adjustment = 'adjustment';

    /** Ordine di rifornimento accettato: merce impegnata in sede (impegnato +). */
    case ReplenishmentReserved = 'replenishment_reserved';

    /** Ordine di rifornimento spedito: merce uscita dalla sede (giacenza − e impegnato −). */
    case ReplenishmentShipped = 'replenishment_shipped';

    /** Ordine di rifornimento ricevuto: merce entrata nella giacenza dell'agent nell'hub. */
    case ReplenishmentReceived = 'replenishment_received';
}

<?php

namespace App\Modules\Inventory\Enums;

/**
 * Tipi di movimento di magazzino (ADR 0006). Il valore stringa è quello salvato nella
 * colonna stock_movements.type e restituito dalle API.
 *
 * I tipi legati agli ordini di rifornimento e di prelievo si aggiungono con i passi 5 e 6.
 */
enum StockMovementType: string
{
    /** Giacenza iniziale caricata con i dati di esempio. */
    case InitialLoad = 'initial_load';

    /** Rettifica inventariale della sede, registrata dall'admin. */
    case Adjustment = 'adjustment';
}

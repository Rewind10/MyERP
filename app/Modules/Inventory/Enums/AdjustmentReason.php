<?php

namespace App\Modules\Inventory\Enums;

/**
 * Causali della rettifica inventariale. Con "other" la nota è obbligatoria.
 */
enum AdjustmentReason: string
{
    /** Differenza emersa dal conteggio fisico. */
    case PhysicalCount = 'physical_count';

    /** Merce danneggiata e non più utilizzabile. */
    case Damaged = 'damaged';

    /** Merce smarrita. */
    case Lost = 'lost';

    /** Correzione di un errore di registrazione. */
    case RecordingError = 'recording_error';

    /** Altro motivo, descritto nella nota. */
    case Other = 'other';
}

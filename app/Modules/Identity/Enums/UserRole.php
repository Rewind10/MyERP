<?php

namespace App\Modules\Identity\Enums;

/**
 * Ruoli degli utenti (ADR 0005).
 *
 * Ogni utente ha un solo ruolo. Il valore stringa è quello salvato
 * nella colonna users.role e restituito dalle API.
 */
enum UserRole: string
{
    /** Super admin: unico a gestire le impostazioni di sistema. */
    case Su = 'su';

    /** Sede centrale: anagrafiche, stock centrale, ordini di rifornimento. */
    case Admin = 'admin';

    /** Agente: ordina alla sede e invia prelievi verso i customer. */
    case Agent = 'agent';

    /** Operatore di magazzino: riceve la merce e lavora i prelievi. */
    case Operator = 'operator';
}

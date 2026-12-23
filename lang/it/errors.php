<?php

/*
|--------------------------------------------------------------------------
| Messaggi degli errori delle API (ADR 0015)
|--------------------------------------------------------------------------
|
| Una chiave per ogni codice di errore restituito dal back-end.
|
*/

return [
    'validation_failed' => 'I dati inviati non sono validi.',
    'unauthenticated' => 'Autenticazione richiesta.',
    'forbidden' => 'Non hai i permessi per eseguire questa operazione.',
    'not_found' => 'La risorsa richiesta non esiste.',
    'too_many_requests' => 'Troppe richieste. Riprova più tardi.',
    'http_error' => 'La richiesta non può essere elaborata.',
    'server_error' => 'Si è verificato un errore imprevisto.',

    // Autenticazione (modulo Identity)
    'invalid_credentials' => 'Email o password non corrette.',
    'account_disabled' => 'L\'account è disattivato. Contatta l\'amministratore.',
    'login_locked' => 'Troppi tentativi di accesso. Riprova tra :minutes minuti.',
    'demo_account_locked' => 'Nella versione demo questo account non può essere modificato.',
    'demo_unavailable' => 'L\'accesso dimostrativo non è disponibile.',
    'invalid_refresh_token' => 'La sessione è scaduta. Effettua di nuovo l\'accesso.',
    'password_change_required' => 'Devi cambiare la password temporanea prima di continuare.',

    // Anagrafiche
    'warehouse_in_use' => 'All\'hub sono assegnati :count utenti attivi: spostarli o disattivarli prima di disattivare l\'hub.',

    // Giacenze (modulo Inventory)
    'stock_below_reserved' => 'La quantità contata non può essere inferiore alla quantità impegnata dagli ordini in corso (:reserved).',
    'adjustment_without_change' => 'La quantità contata coincide con la giacenza registrata: non c\'è nessuna rettifica da registrare.',
    'insufficient_stock' => 'La giacenza disponibile non è sufficiente per alcuni articoli dell\'ordine.',

    // Ordini (comuni a rifornimenti e prelievi, moduli Replenishment e Fulfillment)
    'invalid_transition' => 'L\'operazione non è consentita nello stato attuale dell\'ordine.',
    'draft_already_exists' => 'Esiste già una bozza di questo tipo di ordine: completarla o eliminarla prima di crearne una nuova.',
    'order_not_editable' => 'L\'ordine è già stato inviato e non può più essere modificato.',
    'order_empty' => 'L\'ordine non contiene righe: aggiungere almeno un articolo prima dell\'invio.',
    'agent_without_warehouse' => 'L\'agent non è assegnato a un hub: non è possibile indicare la destinazione della merce.',
    'customer_not_available' => 'Il cliente dell\'ordine non è più attivo o non è più associato all\'agent.',
    'picking_limit_exceeded' => 'Alcune righe superano il disponibile nella giacenza dell\'agent: verificare le quantità indicate.',
    'replenishment_limit_exceeded' => 'Alcune righe superano la quantità ordinabile (giacenza massima o disponibile della sede): verificare le quantità indicate.',
];

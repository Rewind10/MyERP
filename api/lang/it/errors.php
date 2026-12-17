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
];

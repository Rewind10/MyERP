<?php

namespace App\Core\Exceptions;

use RuntimeException;

/**
 * Eccezione base per le violazioni delle regole di dominio
 * (es. transizione di stato non consentita, giacenza insufficiente).
 *
 * Ogni sottoclasse dichiara un codice stabile, che il front-end usa per
 * riconoscere l'errore (ADR 0015), e la chiave di traduzione del messaggio.
 * Il gestore delle API la converte in una risposta HTTP con lo stato indicato
 * (409 Conflict di default).
 */
abstract class DomainException extends RuntimeException
{
    /**
     * Codice stabile dell'errore, es. "invalid_transition".
     */
    abstract public function errorCode(): string;

    /**
     * Stato HTTP della risposta.
     */
    public function status(): int
    {
        return 409;
    }

    /**
     * Messaggio tradotto per l'utente.
     *
     * Di default usa la chiave errors.<codice> di lang/it/errors.php;
     * le sottoclassi possono sovrascriverlo per aggiungere parametri.
     */
    public function userMessage(): string
    {
        return __('errors.'.$this->errorCode());
    }

    /**
     * Dettagli aggiuntivi da includere nella risposta (es. stato attuale dell'ordine).
     *
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return [];
    }
}

<?php

namespace App\Core\Settings\Data;

use Illuminate\Support\Carbon;

/**
 * Descrizione completa di un'impostazione, per la sezione "Impostazioni".
 */
final readonly class SettingData
{
    /**
     * @param  string  $key  chiave, es. "auth.access_token_ttl_minutes"
     * @param  string  $group  gruppo, ricavato dal prefisso della chiave (es. "auth")
     * @param  string  $type  tipo del valore: int, bool o string
     * @param  int|bool|string  $value  valore attuale
     * @param  int|bool|string  $default  valore predefinito
     * @param  int|null  $min  minimo consentito (solo numeri)
     * @param  int|null  $max  massimo consentito (solo numeri)
     * @param  bool  $customized  true se il valore è stato personalizzato
     * @param  Carbon|null  $updatedAt  data dell'ultima modifica
     * @param  int|null  $updatedById  utente che ha eseguito l'ultima modifica
     * @param  string|null  $updatedByName  nome di quell'utente
     */
    public function __construct(
        public string $key,
        public string $group,
        public string $type,
        public int|bool|string $value,
        public int|bool|string $default,
        public ?int $min,
        public ?int $max,
        public bool $customized,
        public ?Carbon $updatedAt,
        public ?int $updatedById,
        public ?string $updatedByName,
    ) {}
}

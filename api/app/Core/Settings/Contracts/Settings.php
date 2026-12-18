<?php

namespace App\Core\Settings\Contracts;

use App\Core\Settings\Data\SettingData;
use App\Core\Settings\Exceptions\InvalidSettingValueException;
use App\Core\Settings\Exceptions\UnknownSettingException;

/**
 * Contratto pubblico per leggere e modificare le impostazioni di sistema (ADR 0012).
 *
 * I moduli dipendono da questa interfaccia e non dall'implementazione:
 * il binding è registrato nel CoreServiceProvider.
 */
interface Settings
{
    /**
     * Restituisce il valore di un'impostazione, già convertito nel suo tipo.
     *
     * Se il valore non è mai stato modificato restituisce il default definito
     * in config/myerp.php.
     *
     * @throws UnknownSettingException se la chiave non è definita in config/myerp.php
     */
    public function get(string $key): int|bool|string;

    /**
     * Restituisce il valore di un'impostazione di tipo intero.
     *
     * Scorciatoia tipizzata di get(), utile dove serve un int certo
     * (es. durate e soglie).
     *
     * @throws UnknownSettingException se la chiave non è definita
     */
    public function int(string $key): int;

    /**
     * Modifica il valore di un'impostazione.
     *
     * @param  int|null  $userId  utente che esegue la modifica (tracciato in tabella)
     *
     * @throws UnknownSettingException se la chiave non è definita
     * @throws InvalidSettingValueException se il valore non rispetta tipo o intervallo
     */
    public function set(string $key, int|bool|string $value, ?int $userId = null): void;

    /**
     * Elenco completo delle impostazioni con il valore corrente.
     *
     * @return array<string, int|bool|string>
     */
    public function all(): array;

    /**
     * Definizione di un'impostazione: default, tipo e limiti (config/myerp.php).
     *
     * @return array{default: int|bool|string, type: string, min?: int, max?: int}
     *
     * @throws UnknownSettingException se la chiave non è definita
     */
    public function definition(string $key): array;

    /**
     * Indica se la chiave è un'impostazione definita in config/myerp.php.
     */
    public function has(string $key): bool;

    /**
     * Ripristina il valore predefinito eliminando la personalizzazione.
     *
     * @throws UnknownSettingException se la chiave non è definita
     */
    public function reset(string $key): void;

    /**
     * Descrizione completa di ogni impostazione (valore, default, limiti, ultima modifica),
     * usata dalla sezione "Impostazioni".
     *
     * @return list<SettingData>
     */
    public function describe(): array;
}

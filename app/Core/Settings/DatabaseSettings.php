<?php

namespace App\Core\Settings;

use App\Core\Settings\Contracts\Settings;
use App\Core\Settings\Data\SettingData;
use App\Core\Settings\Exceptions\InvalidSettingValueException;
use App\Core\Settings\Exceptions\UnknownSettingException;
use App\Core\Settings\Models\Setting;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * Implementazione delle impostazioni di sistema su database con cache (ADR 0012).
 *
 * Lettura: cache → tabella settings → default di config/myerp.php.
 * Scrittura: validazione del valore, salvataggio in tabella, invalidazione della cache.
 *
 * La cache usa lo store configurato in CACHE_STORE: Redis in sviluppo,
 * database o file su hosting condiviso (ADR 0013).
 */
class DatabaseSettings implements Settings
{
    /**
     * Prefisso delle chiavi in cache, per non collidere con altri dati.
     */
    private const CACHE_PREFIX = 'myerp:settings:';

    /**
     * @param  Config  $config  configurazione di Laravel (per le definizioni in myerp.settings)
     * @param  Cache  $cache  store di cache
     */
    public function __construct(
        private readonly Config $config,
        private readonly Cache $cache,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function get(string $key): int|bool|string
    {
        $definition = $this->definition($key);

        // Il valore letto dal database resta in cache finché non viene modificato:
        // set() invalida la chiave, quindi non serve una scadenza.
        $stored = $this->cache->rememberForever(
            self::CACHE_PREFIX.$key,
            fn () => Setting::query()->where('key', $key)->value('value'),
        );

        return $this->cast($stored ?? $definition['default'], $definition['type']);
    }

    /**
     * {@inheritDoc}
     */
    public function int(string $key): int
    {
        return (int) $this->get($key);
    }

    /**
     * {@inheritDoc}
     */
    public function set(string $key, int|bool|string $value, ?int $userId = null): void
    {
        $definition = $this->definition($key);
        $this->validate($key, $value, $definition);

        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $this->cast($value, $definition['type']), 'updated_by' => $userId],
        );

        // Invalidazione: la lettura successiva ricarica il nuovo valore dal database.
        $this->cache->forget(self::CACHE_PREFIX.$key);
    }

    /**
     * {@inheritDoc}
     */
    public function all(): array
    {
        $values = [];
        foreach (array_keys($this->definitions()) as $key) {
            $values[$key] = $this->get($key);
        }

        return $values;
    }

    /**
     * {@inheritDoc}
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->definitions());
    }

    /**
     * {@inheritDoc}
     */
    public function reset(string $key): void
    {
        $this->definition($key);

        Setting::query()->where('key', $key)->delete();

        // Invalidazione: la lettura successiva torna al valore predefinito.
        $this->cache->forget(self::CACHE_PREFIX.$key);
    }

    /**
     * {@inheritDoc}
     *
     * Legge tutte le personalizzazioni con UNA query (più quella dell'utente che le ha
     * modificate, caricata con eager loading), invece di una lettura per impostazione.
     */
    public function describe(): array
    {
        $stored = Setting::query()->with('updatedBy')->get()->keyBy('key');

        $items = [];
        foreach ($this->definitions() as $key => $definition) {
            /** @var Setting|null $row */
            $row = $stored->get($key);
            $updatedBy = $row?->updatedBy;

            $items[] = new SettingData(
                key: $key,
                group: strtok($key, '.') ?: $key,
                type: $definition['type'],
                value: $this->cast($row !== null ? $row->value : $definition['default'], $definition['type']),
                default: $definition['default'],
                min: $definition['min'] ?? null,
                max: $definition['max'] ?? null,
                customized: $row !== null,
                updatedAt: $row?->updated_at,
                updatedById: $row?->updated_by,
                updatedByName: $updatedBy !== null ? (string) $updatedBy->getAttribute('name') : null,
            );
        }

        return $items;
    }

    /**
     * Definizioni di tutte le impostazioni (config/myerp.php).
     *
     * @return array<string, array{default: int|bool|string, type: string, min?: int, max?: int}>
     */
    private function definitions(): array
    {
        /** @var array<string, array{default: int|bool|string, type: string, min?: int, max?: int}> $definitions */
        $definitions = $this->config->get('myerp.settings', []);

        return $definitions;
    }

    /**
     * {@inheritDoc}
     */
    public function definition(string $key): array
    {
        return $this->definitions()[$key] ?? throw new UnknownSettingException($key);
    }

    /**
     * Converte un valore nel tipo dichiarato dall'impostazione.
     */
    private function cast(mixed $value, string $type): int|bool|string
    {
        return match ($type) {
            'int' => (int) $value,
            'bool' => (bool) $value,
            default => (string) $value,
        };
    }

    /**
     * Verifica che il valore rispetti tipo e intervallo dichiarati.
     *
     * @param  array{default: int|bool|string, type: string, min?: int, max?: int}  $definition
     *
     * @throws InvalidSettingValueException se il valore non è valido
     */
    private function validate(string $key, int|bool|string $value, array $definition): void
    {
        $validType = match ($definition['type']) {
            'int' => is_int($value),
            'bool' => is_bool($value),
            default => is_string($value),
        };

        if (! $validType) {
            throw new InvalidSettingValueException($key, "atteso tipo {$definition['type']}");
        }

        if (is_int($value) && isset($definition['min']) && $value < $definition['min']) {
            throw new InvalidSettingValueException($key, "minimo {$definition['min']}");
        }

        if (is_int($value) && isset($definition['max']) && $value > $definition['max']) {
            throw new InvalidSettingValueException($key, "massimo {$definition['max']}");
        }
    }
}

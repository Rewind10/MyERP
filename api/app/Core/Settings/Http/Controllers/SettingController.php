<?php

namespace App\Core\Settings\Http\Controllers;

use App\Core\Settings\Contracts\Settings;
use App\Core\Settings\Data\SettingData;
use App\Core\Settings\Http\Requests\UpdateSettingRequest;
use App\Core\Settings\Http\Resources\SettingResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Endpoint della sezione "Impostazioni" (ADR 0012), riservati al ruolo su
 * tramite il permesso "manage-settings" applicato alle rotte.
 */
class SettingController
{
    /**
     * @param  Settings  $settings  servizio delle impostazioni
     */
    public function __construct(private readonly Settings $settings) {}

    /**
     * GET /api/v1/settings
     *
     * Elenco completo delle impostazioni con valori, limiti e ultima modifica.
     */
    public function index(): AnonymousResourceCollection
    {
        return SettingResource::collection($this->settings->describe());
    }

    /**
     * PUT /api/v1/settings/{key}
     *
     * Modifica un'impostazione; l'effetto è immediato (cache invalidata).
     * Chiave inesistente (404) e validazione sono gestite da UpdateSettingRequest.
     */
    public function update(string $key, UpdateSettingRequest $request): SettingResource
    {
        /** @var int|null $userId */
        $userId = $request->user()?->getAuthIdentifier();

        $this->settings->set($key, $request->typedValue(), $userId);

        return new SettingResource($this->find($key));
    }

    /**
     * DELETE /api/v1/settings/{key}
     *
     * Ripristina il valore predefinito.
     */
    public function destroy(string $key): SettingResource
    {
        $this->ensureExists($key);

        $this->settings->reset($key);

        return new SettingResource($this->find($key));
    }

    /**
     * Interrompe con 404 se la chiave non è un'impostazione definita.
     */
    private function ensureExists(string $key): void
    {
        abort_unless($this->settings->has($key), 404);
    }

    /**
     * Descrizione aggiornata di una singola impostazione.
     */
    private function find(string $key): SettingData
    {
        return collect($this->settings->describe())->firstOrFail(fn (SettingData $item) => $item->key === $key);
    }
}

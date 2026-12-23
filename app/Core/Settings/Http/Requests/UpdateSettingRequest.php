<?php

namespace App\Core\Settings\Http\Requests;

use App\Core\Settings\Contracts\Settings;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validazione della modifica di un'impostazione.
 *
 * Le regole non sono scritte qui: derivano dalla definizione dell'impostazione
 * in config/myerp.php (tipo, minimo, massimo), l'unica fonte di questi limiti.
 * Una chiave inesistente restituisce 404 prima della validazione.
 */
class UpdateSettingRequest extends FormRequest
{
    /**
     * L'autorizzazione è già applicata dalla rotta (can:manage-settings).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Eseguito prima della validazione: una chiave non definita è una risorsa
     * inesistente (404), non un errore di validazione.
     */
    protected function prepareForValidation(): void
    {
        abort_unless(app(Settings::class)->has($this->settingKey()), 404);
    }

    /**
     * Regole costruite dalla definizione dell'impostazione indicata nell'URL.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $definition = app(Settings::class)->definition($this->settingKey());

        $rules = match ($definition['type']) {
            'int' => ['required', 'integer'],
            'bool' => ['required', 'boolean'],
            default => ['required', 'string', 'max:255'],
        };

        if (isset($definition['min'])) {
            $rules[] = 'min:'.$definition['min'];
        }
        if (isset($definition['max'])) {
            $rules[] = 'max:'.$definition['max'];
        }

        return ['value' => $rules];
    }

    /**
     * Nome del campo nei messaggi di validazione.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['value' => __('settings.value')];
    }

    /**
     * Valore validato, convertito nel tipo dell'impostazione
     * (es. "5" inviato come stringa diventa l'intero 5).
     */
    public function typedValue(): int|bool|string
    {
        $value = $this->validated('value');
        $type = app(Settings::class)->definition($this->settingKey())['type'];

        return match ($type) {
            'int' => (int) $value,
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            default => (string) $value,
        };
    }

    /**
     * Chiave dell'impostazione indicata nell'URL (/settings/{key}).
     */
    private function settingKey(): string
    {
        return (string) $this->route('key');
    }
}

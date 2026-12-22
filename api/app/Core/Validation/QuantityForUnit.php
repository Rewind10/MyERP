<?php

namespace App\Core\Validation;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Regola di validazione: quantità con al più le cifre decimali ammesse dall'unità
 * di misura (0 per i pezzi, 3 per i chilogrammi…).
 *
 * Il controllo è sul testo del numero, non sul valore in virgola mobile, che non
 * rappresenta esattamente i decimali (0.1 + 0.2 ≠ 0.3).
 *
 * Sta nel Core perché le quantità compaiono in più moduli (massimi del catalogo,
 * rettifiche e giacenze di Inventory, poi ordini).
 */
class QuantityForUnit implements ValidationRule
{
    /**
     * @param  int  $decimals  cifre decimali ammesse
     */
    public function __construct(private readonly int $decimals) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $text = is_int($value) || is_float($value) || is_string($value) ? (string) $value : '';
        $pattern = $this->decimals > 0 ? '/^\d+(\.\d{1,'.$this->decimals.'})?$/' : '/^\d+$/';

        if (preg_match($pattern, $text) !== 1) {
            $fail($this->decimals > 0
                ? __('core.quantity_decimals', ['decimals' => $this->decimals])
                : __('core.quantity_integer'));
        }
    }
}

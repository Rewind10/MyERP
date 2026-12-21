<?php

namespace App\Modules\Catalog\Rules;

use App\Modules\Catalog\Support\Ean13;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Regola di validazione: codice a barre EAN-13 con cifra di controllo corretta.
 */
class ValidEan13 implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Ean13::isValid($value)) {
            $fail(__('catalog.barcode_invalid'));
        }
    }
}

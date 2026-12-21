<?php

namespace App\Modules\Customers\Rules;

use App\Modules\Customers\Support\PartitaIva;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Regola di validazione: partita IVA italiana con cifra di controllo corretta.
 * Il valore va normalizzato prima (CustomerRequest toglie spazi e prefisso "IT").
 */
class ValidPartitaIva implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! PartitaIva::isValid($value)) {
            $fail(__('customers.vat_invalid'));
        }
    }
}

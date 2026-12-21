<?php

namespace App\Modules\Customers\Support;

/**
 * Partita IVA italiana: 11 cifre, l'ultima è la cifra di controllo.
 *
 * Calcolo della cifra di controllo sulle prime 10 cifre (posizioni da 1 a 10):
 * - le cifre in posizione dispari si sommano così come sono;
 * - quelle in posizione pari si raddoppiano, sottraendo 9 se il risultato supera 9;
 * - la cifra di controllo è ciò che manca alla somma per arrivare al multiplo di 10.
 * Esempio: 0123456789? → somma 43 → cifra di controllo 7 → 01234567897.
 */
final class PartitaIva
{
    /**
     * Forma normalizzata: senza spazi e senza l'eventuale prefisso "IT".
     */
    public static function normalize(string $value): string
    {
        $value = strtoupper((string) preg_replace('/\s+/', '', $value));

        return str_starts_with($value, 'IT') ? substr($value, 2) : $value;
    }

    /**
     * Cifra di controllo per le prime 10 cifre.
     */
    public static function checkDigit(string $digits10): int
    {
        $sum = 0;
        foreach (str_split($digits10) as $index => $digit) {
            $value = (int) $digit;
            if ($index % 2 === 1) {
                $value *= 2;
                if ($value > 9) {
                    $value -= 9;
                }
            }
            $sum += $value;
        }

        return (10 - $sum % 10) % 10;
    }

    /**
     * Partita IVA completa dalle prime 10 cifre (per i dati di esempio e i test).
     */
    public static function fromDigits(string $digits10): string
    {
        return $digits10.self::checkDigit($digits10);
    }

    /**
     * Indica se il valore (già normalizzato) ha 11 cifre e la cifra di controllo corretta.
     */
    public static function isValid(string $value): bool
    {
        return preg_match('/^\d{11}$/', $value) === 1
            && self::checkDigit(substr($value, 0, 10)) === (int) $value[10];
    }
}

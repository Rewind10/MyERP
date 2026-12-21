<?php

namespace App\Modules\Catalog\Support;

/**
 * Codici a barre EAN-13: 12 cifre più una cifra di controllo.
 *
 * La cifra di controllo si calcola sulle prime 12 cifre: quelle in posizione dispari
 * (da sinistra, partendo da 1) pesano 1, quelle in posizione pari pesano 3; la cifra
 * di controllo è ciò che manca alla somma per arrivare al multiplo di 10 successivo.
 * Esempio: 800123456789 → somma pesata 103 → cifra di controllo 7 → 8001234567897.
 */
final class Ean13
{
    /**
     * Cifra di controllo per un codice di 12 cifre.
     */
    public static function checkDigit(string $digits12): int
    {
        $sum = 0;
        foreach (str_split($digits12) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
        }

        return (10 - $sum % 10) % 10;
    }

    /**
     * Codice completo da 12 cifre: aggiunge la cifra di controllo.
     */
    public static function fromDigits(string $digits12): string
    {
        return $digits12.self::checkDigit($digits12);
    }

    /**
     * Indica se il codice ha 13 cifre e la cifra di controllo corretta.
     */
    public static function isValid(string $code): bool
    {
        return preg_match('/^\d{13}$/', $code) === 1
            && self::checkDigit(substr($code, 0, 12)) === (int) $code[12];
    }
}

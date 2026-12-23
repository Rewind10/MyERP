<?php

namespace App\Core\Support;

/**
 * Aritmetica esatta sulle quantità (giacenze, massimi, ordini).
 *
 * Le colonne del database sono decimal(12,3) e arrivano come stringhe ("12.500"):
 * sommarle o sottrarle come float introdurrebbe errori di arrotondamento
 * (0.1 + 0.2 ≠ 0.3). Le quantità si convertono quindi in millesimi interi, si calcola
 * sugli interi e si riconvertono in stringa con tre decimali.
 */
final class Quantity
{
    /** Cifre decimali gestite (scala delle colonne decimal). */
    public const SCALE = 3;

    /** Millesimi in un'unità. */
    private const FACTOR = 1000;

    /**
     * Quantità in millesimi interi: "12.5" → 12500, "-0.25" → -250.
     * I decimali oltre il terzo vengono troncati (le regole di validazione li escludono prima).
     */
    public static function toThousandths(string|int|float $value): int
    {
        $text = is_float($value) ? number_format($value, self::SCALE, '.', '') : trim((string) $value);
        $negative = str_starts_with($text, '-');
        [$integer, $fraction] = array_pad(explode('.', ltrim($text, '+-'), 2), 2, '');
        $fraction = substr(str_pad($fraction, self::SCALE, '0'), 0, self::SCALE);
        $thousandths = (int) ($integer === '' ? '0' : $integer) * self::FACTOR + (int) $fraction;

        return $negative ? -$thousandths : $thousandths;
    }

    /**
     * Quantità come stringa con tre decimali, nel formato delle colonne: 12500 → "12.500".
     */
    public static function fromThousandths(int $thousandths): string
    {
        $sign = $thousandths < 0 ? '-' : '';
        $absolute = abs($thousandths);

        return $sign.intdiv($absolute, self::FACTOR).'.'.str_pad((string) ($absolute % self::FACTOR), self::SCALE, '0', STR_PAD_LEFT);
    }

    /**
     * Normalizza una quantità nel formato delle colonne: "5" → "5.000".
     */
    public static function normalize(string|int|float $value): string
    {
        return self::fromThousandths(self::toThousandths($value));
    }
}

<?php

use App\Core\Support\Quantity;

/*
|--------------------------------------------------------------------------
| Aritmetica esatta sulle quantità
|--------------------------------------------------------------------------
*/

it('converte le quantità in millesimi e ritorno', function (string|int|float $value, int $thousandths, string $text) {
    expect(Quantity::toThousandths($value))->toBe($thousandths)
        ->and(Quantity::fromThousandths($thousandths))->toBe($text);
})->with([
    'intero' => [5, 5000, '5.000'],
    'stringa con decimali' => ['12.5', 12500, '12.500'],
    'formato delle colonne' => ['0.250', 250, '0.250'],
    'negativo' => ['-3.25', -3250, '-3.250'],
    'negativo sotto l\'unità' => ['-0.05', -50, '-0.050'],
    'float' => [0.1, 100, '0.100'],
]);

it('somma senza errori di arrotondamento', function () {
    $sum = Quantity::toThousandths('0.1') + Quantity::toThousandths('0.2');

    expect(Quantity::fromThousandths($sum))->toBe('0.300')
        ->and(Quantity::normalize('7'))->toBe('7.000');
});

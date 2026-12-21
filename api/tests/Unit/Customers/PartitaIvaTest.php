<?php

use App\Modules\Customers\Support\PartitaIva;

/*
|--------------------------------------------------------------------------
| Partita IVA italiana
|--------------------------------------------------------------------------
*/

it('calcola la cifra di controllo', function () {
    expect(PartitaIva::checkDigit('0123456789'))->toBe(7)
        ->and(PartitaIva::fromDigits('0123456789'))->toBe('01234567897');
});

it('normalizza togliendo spazi e prefisso IT', function () {
    expect(PartitaIva::normalize(' it 0123 4567 897 '))->toBe('01234567897');
});

it('riconosce le partite IVA valide e rifiuta quelle errate', function (string $value, bool $valid) {
    expect(PartitaIva::isValid($value))->toBe($valid);
})->with([
    'valida' => ['01234567897', true],
    'cifra di controllo errata' => ['01234567890', false],
    'troppo corta' => ['0123456789', false],
    'con lettere' => ['0123456789A', false],
]);

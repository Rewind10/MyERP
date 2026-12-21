<?php

use App\Modules\Catalog\Support\Ean13;

/*
|--------------------------------------------------------------------------
| Codici a barre EAN-13
|--------------------------------------------------------------------------
*/

it('calcola la cifra di controllo', function () {
    expect(Ean13::checkDigit('200123456789'))->toBe(3)
        ->and(Ean13::fromDigits('200987654321'))->toBe('2009876543213');
});

it('riconosce i codici validi e rifiuta quelli errati', function (string $code, bool $valid) {
    expect(Ean13::isValid($code))->toBe($valid);
})->with([
    'valido' => ['2009876543213', true],
    'cifra di controllo errata' => ['2009876543210', false],
    'troppo corto' => ['200987654321', false],
    'con lettere' => ['20098765432A3', false],
]);

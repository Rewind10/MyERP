<?php

use App\Modules\Catalog\Support\Ean13;

/*
|--------------------------------------------------------------------------
| Codici a barre EAN-13
|--------------------------------------------------------------------------
*/

it('calcola la cifra di controllo', function () {
    expect(Ean13::checkDigit('800123456789'))->toBe(7)
        ->and(Ean13::fromDigits('400638133393'))->toBe('4006381333931');
});

it('riconosce i codici validi e rifiuta quelli errati', function (string $code, bool $valid) {
    expect(Ean13::isValid($code))->toBe($valid);
})->with([
    'valido' => ['4006381333931', true],
    'cifra di controllo errata' => ['4006381333932', false],
    'troppo corto' => ['400638133393', false],
    'con lettere' => ['40063813339A1', false],
]);

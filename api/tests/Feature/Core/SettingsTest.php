<?php

use App\Core\Settings\Contracts\Settings;
use App\Core\Settings\Exceptions\InvalidSettingValueException;
use App\Core\Settings\Exceptions\UnknownSettingException;

/*
|--------------------------------------------------------------------------
| Impostazioni di sistema (ADR 0012)
|--------------------------------------------------------------------------
*/

it('restituisce il default quando il valore non è stato modificato', function () {
    expect(app(Settings::class)->int('auth.access_token_ttl_minutes'))->toBe(5);
});

it('restituisce il nuovo valore dopo una modifica', function () {
    $settings = app(Settings::class);

    // La prima lettura popola la cache: la modifica deve invalidarla.
    $settings->get('auth.max_login_attempts');
    $settings->set('auth.max_login_attempts', 3);

    expect($settings->int('auth.max_login_attempts'))->toBe(3);
});

it('rifiuta un valore fuori dall\'intervallo consentito', function () {
    app(Settings::class)->set('auth.access_token_ttl_minutes', 0);
})->throws(InvalidSettingValueException::class);

it('rifiuta una chiave non definita', function () {
    app(Settings::class)->get('chiave.inesistente');
})->throws(UnknownSettingException::class);

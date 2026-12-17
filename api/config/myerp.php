<?php

/*
|--------------------------------------------------------------------------
| Configurazione di MyERP
|--------------------------------------------------------------------------
|
| Definizione delle impostazioni di sistema (ADR 0012).
|
| Ogni impostazione ha:
| - default: valore usato finché il "su" non lo modifica (tabella settings);
| - type:    tipo del valore (int, bool, string), usato per la conversione e la validazione;
| - min/max: intervallo consentito per i valori numerici.
|
| Solo le chiavi elencate qui possono essere lette o modificate: è l'unica fonte
| delle impostazioni esistenti, usata dal SettingsService e, in futuro, dalla
| sezione "Impostazioni" del front-end.
|
*/

return [

    'settings' => [

        // Durata dell'access token (ADR 0004).
        'auth.access_token_ttl_minutes' => [
            'default' => 5,
            'type' => 'int',
            'min' => 1,
            'max' => 60,
        ],

        // Durata del refresh token: oltre questo tempo serve un nuovo login.
        'auth.refresh_token_ttl_hours' => [
            'default' => 12,
            'type' => 'int',
            'min' => 1,
            'max' => 720,
        ],

        // Tentativi di login falliti consentiti prima del blocco.
        'auth.max_login_attempts' => [
            'default' => 5,
            'type' => 'int',
            'min' => 1,
            'max' => 20,
        ],

        // Durata del blocco dopo i tentativi falliti.
        'auth.login_lockout_minutes' => [
            'default' => 15,
            'type' => 'int',
            'min' => 1,
            'max' => 1440,
        ],

        // Giorni dopo i quali una spedizione non ricevuta viene segnalata all'admin.
        'replenishment.unreceived_alert_days' => [
            'default' => 3,
            'type' => 'int',
            'min' => 1,
            'max' => 60,
        ],

    ],

];

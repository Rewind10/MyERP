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

    /*
    |--------------------------------------------------------------------------
    | Versione delle API
    |--------------------------------------------------------------------------
    |
    | Schema 0.<passo della roadmap>.<correzione> fino alla 1.0.0 del rilascio
    | della demo (CHANGELOG.md). Aggiornata a ogni rilascio del back-end.
    |
    */

    'version' => '1.0.1',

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

    /*
    |--------------------------------------------------------------------------
    | Cookie del refresh token (ADR 0004)
    |--------------------------------------------------------------------------
    |
    | Valori legati all'ambiente, quindi letti da .env e non dalle impostazioni:
    | - secure: true in produzione (HTTPS), false in locale (http://localhost);
    | - domain: necessario solo se front-end e API stanno su sottodomini diversi (ADR 0013).
    |
    */

    'refresh_cookie' => [
        'name' => 'myerp_refresh',
        'path' => '/api/v1/auth',
        'secure' => (bool) env('AUTH_COOKIE_SECURE', false),
        'domain' => env('AUTH_COOKIE_DOMAIN'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Modalità demo
    |--------------------------------------------------------------------------
    |
    | Attiva solo sull'installazione dimostrativa (DEMO_MODE=true nel .env del server):
    | - "Accedi come…" nella pagina di login, per i ruoli elencati in DEMO_ROLES, con gli
    |   utenti principali creati dal seeder (seed_users); nessuna password nel front-end;
    | - gli account demo non si possono modificare (password, stato, dati), così un
    |   visitatore non può lasciare fuori quelli successivi;
    | - il comando myerp:demo-reset ricrea database e dati di esempio (cron notturno).
    | throttle_per_minute: accessi demo consentiti per IP in un minuto.
    |
    */

    'demo' => [
        'enabled' => (bool) env('DEMO_MODE', false),
        'roles' => array_values(array_filter(array_map('trim', explode(',', (string) env('DEMO_ROLES', 'admin,agent,operator'))))),
        'throttle_per_minute' => (int) env('DEMO_THROTTLE_PER_MINUTE', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Utenti iniziali (seeder del modulo Identity)
    |--------------------------------------------------------------------------
    |
    | Credenziali lette da .env: non sono scritte nel codice né nel repository.
    | Nome e cognome sono di fantasia. Un utente con email o password vuota non viene creato.
    | Agent e operator vengono assegnati al primo magazzino creato dal seeder di Inventory.
    |
    */

    'seed_users' => [
        'su' => ['email' => env('SEED_SU_EMAIL'), 'password' => env('SEED_SU_PASSWORD'), 'first_name' => 'Giulia', 'last_name' => 'Ferrari'],
        'admin' => ['email' => env('SEED_ADMIN_EMAIL'), 'password' => env('SEED_ADMIN_PASSWORD'), 'first_name' => 'Marco', 'last_name' => 'Colombo'],
        'agent' => ['email' => env('SEED_AGENT_EMAIL'), 'password' => env('SEED_AGENT_PASSWORD'), 'first_name' => 'Luca', 'last_name' => 'Bianchi'],
        'operator' => ['email' => env('SEED_OPERATOR_EMAIL'), 'password' => env('SEED_OPERATOR_PASSWORD'), 'first_name' => 'Sara', 'last_name' => 'Romano'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Elenchi paginati (ADR 0015)
    |--------------------------------------------------------------------------
    */

    'pagination' => [
        'default_per_page' => 25,
        'max_per_page' => 100,
    ],

];

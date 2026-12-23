<?php

/*
|--------------------------------------------------------------------------
| CORS (richieste da un'origine diversa)
|--------------------------------------------------------------------------
|
| In sviluppo front-end e API stanno sullo stesso indirizzo (proxy di Vite): non serve
| nessuna origine. In produzione il front-end (myerp.appsphere.it) chiama le API da un
| altro sottodominio (myerp-api.appsphere.it): l'origine va elencata in
| CORS_ALLOWED_ORIGINS (più origini separate da virgola).
|
| supports_credentials: il browser invia e riceve il cookie del refresh token anche
| tra i due sottodomini. Con le credenziali le origini devono essere esplicite (mai "*").
| I due sottodomini appartengono allo stesso sito (appsphere.it), quindi il cookie
| SameSite=Strict resta valido (ADR 0013).
|
*/

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => true,

];

# Rilascio e installazione della demo

Guida operativa per pubblicare MyERP sull'hosting condiviso (cPanel) con due sottodomini:

| Sottodominio | Contenuto | Branch | Cartella sul server | Cartella pubblica |
| --- | --- | --- | --- | --- |
| `myerp-api.appsphere.it` | API Laravel | `release-api` | `~/myerp-api.appsphere.it` | `~/myerp-api.appsphere.it` (inoltro a `public/`, vedi 2.3) |
| `myerp.appsphere.it` | Front-end compilato | `release-web` | `~/myerp.appsphere.it` | `~/myerp.appsphere.it` |

Decisioni di riferimento: ADR 0013 (hosting condiviso) e 0016 (branch di rilascio separati).
Sul server non servono Composer né Node: i branch di rilascio contengono già dipendenze e build.

## 1. Rilascio dal PC di sviluppo

Prerequisiti: Docker Desktop avviato, branch `main` senza modifiche in sospeso e allineato a
GitHub, versione aggiornata (`api/config/myerp.php` o `web/package.json`) con CHANGELOG.

```powershell
.\scripts\release.ps1 -Part api
.\scripts\release.ps1 -Part web
```

Lo script esegue i controlli nei container, prepara i file nella cartella di lavoro
`..\MyERP-release-<parte>` (creata al primo rilascio), crea il commit `release(<parte>): <versione>`,
il tag `<parte>-v<versione>` e li invia a GitHub. Le due parti si rilasciano in modo indipendente.

## 2. Prima installazione sul server

### 2.1 Database
Da cPanel, **Database MySQL**: creare il database e l'utente con tutti i privilegi sul database.
Nome e utente hanno il prefisso dell'account (es. `vuappsph_myerp`). Il server usa MariaDB 11.4,
compatibile con colonne calcolate e vincoli CHECK usati dalle migrazioni.

### 2.2 Codice
Via SSH, nella cartella principale dell'account:

```bash
cd ~
git clone --branch release-api --single-branch https://github.com/Rewind10/MyERP.git myerp-api.appsphere.it
git clone --branch release-web --single-branch https://github.com/Rewind10/MyERP.git myerp.appsphere.it
```

Il repository è pubblico: il clone via HTTPS non richiede chiavi.

### 2.3 Sottodomini
Da cPanel, **Domini → Crea un nuovo dominio**, deselezionando la cartella condivisa:
- `myerp-api.appsphere.it` → cartella `myerp-api.appsphere.it`
- `myerp.appsphere.it` → cartella `myerp.appsphere.it`

La cartella pubblica delle API è la cartella principale del clone: un `.htaccess` (fuori dal
branch di rilascio, creato a mano una sola volta) inoltra ogni richiesta a `public/` e nega
l'accesso a file nascosti (`.env`), cartelle e file dell'applicazione anche se la riscrittura
non fosse attiva. In alternativa, più robusta, la cartella pubblica può puntare direttamente a
`myerp-api.appsphere.it/public` (in quel caso il `.htaccess` principale non serve).

```apache
Options -Indexes

<FilesMatch "^\.">
    Require all denied
</FilesMatch>

RedirectMatch 404 ^/(app|bootstrap|config|database|lang|resources|routes|storage|tests|vendor)(/|$)
RedirectMatch 404 ^/(artisan|composer\.json|composer\.lock|phpunit\.xml|phpstan\.neon|pint\.json|README\.md)$

RewriteEngine On
RewriteRule ^(.*)$ public/$1 [L]
```

Verifica: `/up` risponde 200; `/.env`, `/vendor/autoload.php`, `/composer.json` rispondono 403 o 404.

Poi:
- **MultiPHP Manager**: PHP 8.4 per `myerp-api.appsphere.it` (il PHP da terminale è già 8.4, ma
  il sito usa la versione predefinita dell'account finché non viene cambiata; Laravel 13 richiede
  PHP 8.4). cPanel aggiunge al `.htaccess` principale il blocco "SP php handler";
- **SSL/TLS Status**: certificato (AutoSSL) per entrambi i sottodomini. Il cookie della sessione
  viaggia solo in HTTPS.

### 2.4 Configurazione delle API
```bash
cd ~/myerp-api.appsphere.it
cp .env.production.example .env
nano .env          # database, utenti iniziali (password tra apici singoli)
php artisan key:generate
php artisan migrate --seed --force
php artisan config:cache
php artisan route:cache
```

Valori principali del `.env` (modello completo in `api/.env.production.example`):

| Variabile | Valore |
| --- | --- |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| `APP_URL` | `https://myerp-api.appsphere.it` |
| `DB_*` | database creato in cPanel, `DB_HOST=localhost` |
| `CACHE_STORE` / `QUEUE_CONNECTION` | `file` / `sync` (niente Redis né processi in background) |
| `AUTH_COOKIE_SECURE` | `true` |
| `CORS_ALLOWED_ORIGINS` | `https://myerp.appsphere.it` |
| `DEMO_MODE` / `DEMO_ROLES` | `true` / `admin,agent,operator` |
| `SEED_*` | utenti iniziali: il super admin è riservato, gli altri sono gli account demo |

Il file `.env` esiste solo sul server: non va mai copiato nel repository.

### 2.5 Ripristino notturno della demo
Da cPanel, **Processi Cron**, una volta al giorno (es. alle 3:00, minuto `0`, ora `3`):

```
/usr/local/bin/php /home2/vuappsph/myerp-api.appsphere.it/artisan myerp:demo-reset > /dev/null 2>&1
```

Il comando ricrea database e dati di esempio (solo con `DEMO_MODE=true`) e svuota la cache.
Le sessioni aperte terminano.

### 2.6 Verifica
- `https://myerp-api.appsphere.it/up` risponde 200;
- `https://myerp.appsphere.it` mostra il login con i pulsanti "Accedi come…";
- l'accesso come Admin apre la dashboard e il ricaricamento della pagina mantiene la sessione
  (cookie del refresh token tra i due sottodomini).

## 3. Aggiornamenti

Dopo il rilascio dal PC (punto 1):

```bash
# API
cd ~/myerp-api.appsphere.it
git pull
php artisan migrate --force
php artisan config:cache
php artisan route:cache

# Front-end
cd ~/myerp.appsphere.it
git pull
```

Dopo una modifica del `.env` va ripetuto `php artisan config:cache`.

## 4. Ritorno alla versione precedente

```bash
cd ~/myerp-api.appsphere.it      # oppure ~/myerp.appsphere.it
git fetch --tags
git checkout api-v1.0.0          # tag della versione da ripristinare
php artisan config:cache && php artisan route:cache   # solo per le API
```

Per tornare all'ultima versione: `git checkout release-api && git pull`. Le migrazioni non
vengono annullate in automatico: un ritorno indietro che le coinvolge va valutato caso per caso
(nella demo basta `php artisan myerp:demo-reset`).

## 5. Problemi frequenti

| Sintomo | Causa probabile |
| --- | --- |
| Errore 500 subito dopo l'installazione | `.env` mancante o `APP_KEY` vuota; dettagli in `storage/logs/` |
| "Composer detected issues in your platform: PHP >= 8.4.1" | Sottodominio con una versione di PHP diversa: impostare PHP 8.4 nel MultiPHP Manager |
| `/up` risponde Not Found di Apache | Cartella pubblica errata o `.htaccess` mancante (punto 2.3) |
| Il login riesce ma al ricaricamento si torna all'accesso | Certificato HTTPS mancante o `AUTH_COOKIE_SECURE` non coerente |
| Errore CORS nella console del browser | `CORS_ALLOWED_ORIGINS` diverso dall'indirizzo del front-end, o `config:cache` non ripetuto |
| Pagina 404 aprendo un indirizzo interno (es. `/about`) | `.htaccess` del front-end mancante o `mod_rewrite` non attivo |
| Pulsanti "Accedi come…" assenti | `DEMO_MODE` non attivo o utenti `SEED_*` non creati |

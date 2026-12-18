# MyERP – Roadmap e stato di avanzamento

Lo sviluppo procede per blocchi: un blocco inizia solo quando il precedente è completo e funzionante.
Ogni passo viene approvato prima di scrivere documentazione o codice.

| Passo | Contenuto | Stato |
| --- | --- | --- |
| 0 | Documentazione iniziale, ADR, README, primo commit | Completato |
| 1 | Ambiente Docker, scheletri Laravel e Vue, **login completo** | In corso (Docker e Laravel installati) |
| 2 | Endpoint e sezione "Impostazioni" per il `su` | Da fare |
| 3 | Anagrafiche: utenti, magazzini, articoli, customer | Da fare |
| 4 | Stock e movimenti di magazzino | Da fare |
| 5 | Ordini di rifornimento | Da fare |
| 6 | Ordini di prelievo | Da fare |
| 7 | Notifiche, code e job schedulato | Da fare |
| 8 | CI con GitHub Actions e SAST | Da fare |
| 9 | Deploy su Serverplan: branch `release-api` e `release-web`, script di rilascio, guida (ADR 0013, 0016) | Da fare |

Gli endpoint vengono aggiunti a [api/endpoints.md](api/endpoints.md) man mano che sono sviluppati.

## Dettaglio passo 1 – Login

**Ambiente Docker:** nginx, PHP-FPM 8.4, MySQL 8.4 (sviluppo + test), Redis, Mailpit, Node/Vite.
Il front-end chiama le API tramite il proxy di Vite.

**Back-end:**
- Laravel 13, Sanctum, Pest, Larastan, Pint.
- Core: SettingsService (durate token, tentativi di login), formato uniforme degli errori.
- Modulo Identity: tabelle `users` (con ruolo), `personal_access_tokens`, `refresh_tokens`, `settings`.
- Endpoint `/auth/login`, `/auth/refresh`, `/auth/logout`, `/auth/me`.
- Seeder: un utente per ruolo, password da `.env`.
- Test Pest: login, blocco tentativi, rotazione refresh, riuso token revocato, logout.

**Front-end:**
- Vite, Vue 3, TypeScript, Vue Router, Pinia, vue-i18n, Axios, PrimeVue.
- Pagina di login (link "Password dimenticata" non attivo), layout dell'area riservata,
  dashboard vuota per ruolo, logout.
- Access token in memoria, refresh automatico, ripristino della sessione al ricaricamento,
  un solo tentativo di refresh su 401, guardie di rotta per ruolo.
- Test Vitest sul servizio di refresh.

## Punto di ripresa
Ultimo aggiornamento: 2026-12-18 (front-end del login scritto, da verificare).

Fatto nel passo 1:
- Ambiente Docker funzionante (PHP 8.4, Nginx, MySQL 8.4 con database di test, Redis, Mailpit, Node);
  container PHP eseguito come `www-data`.
- Laravel 13 in `api/` con Sanctum, Pest, Larastan e Pint; `api/.env` configurato (MySQL, Redis, Mailpit, lingua it).
- Struttura modulare: `app/Core/Providers/ModuleServiceProvider` (rotte `/api/v1` e migrazioni dei moduli), `app/Modules/`.
- Test configurati su MySQL `myerp_test` (in `phpunit.xml`), test architetturali e test del controllo di salute.
- Pulizia: rimossi pagina di benvenuto, rotte di esempio e asset front-end da `api/`.

- Core: impostazioni di sistema (`config/myerp.php`, tabella `settings`, `DatabaseSettings` con cache),
  formato uniforme degli errori (`ApiExceptionRenderer`, `DomainException`), messaggi in `lang/it/errors.php`.
- Decisioni: blocco login di 15 minuti dopo 5 tentativi; traduzioni italiane con `laravel-lang/common`.

- Modulo Identity: modello `User` con ruolo e stato attivo, tabella `refresh_tokens`, `TokenService`
  (emissione, rotazione, rilevamento riuso), Actions `LoginUser` / `RefreshSession` / `LogoutUser`,
  endpoint `/auth/login`, `/auth/refresh`, `/auth/logout`, `/auth/me`, seeder con credenziali da `.env`, test.
- Eloquent in modalità strict fuori dalla produzione (lazy loading e attributi mancanti segnalati).

- Verifica: 26 test verdi, Larastan e Pint senza errori; credenziali dei seeder in `api/.env` (fuori da Git).

- Front-end (2026-12-18): Vue 3 + TypeScript in `web/` con PrimeVue 4 (tema Aura, ADR 0017),
  modalità chiara/scura e colore principale (verde, blu, indaco) salvati nel browser,
  client HTTP con refresh automatico, store della sessione, pagina di login, layout dell'area riservata,
  dashboard vuota, guardie di rotta, traduzioni in `locales/it`, test Vitest dello store.

Prossime attività:
1. Verifica del front-end: avvio con `docker compose up -d node`, prova del login nel browser,
   test, controllo dei tipi e lint.
2. Chiusura del passo 1, poi passo 2 (endpoint e sezione Impostazioni per il `su`).

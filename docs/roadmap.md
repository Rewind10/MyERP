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
Ultimo aggiornamento: 2026-12-16.

Fatto nel passo 1:
- Ambiente Docker funzionante (PHP 8.4, Nginx, MySQL 8.4 con database di test, Redis, Mailpit, Node).
- Container PHP eseguito come `www-data` per evitare problemi di permessi su `storage/` e `bootstrap/cache/`.
- Laravel 13 installato in `api/`; `api/.env` configurato (MySQL, Redis, Mailpit, lingua it); `/up` risponde.

Prossime attività:
1. Verificare che siano installati Sanctum (`install:api`), Pest e Larastan; in caso contrario eseguire i comandi.
2. Struttura modulare: `app/Core`, `app/Modules`, provider base dei moduli, rotte `/api/v1`.
3. Configurazione di Pest (`.env.testing` su `myerp_test`) e Larastan.
4. Pulizia: pagina di benvenuto, rotte web e asset front-end non necessari in `api/`.
5. Poi: logica di login (modulo Identity e Core/Settings).

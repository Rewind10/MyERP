# MyERP – Roadmap e stato di avanzamento

Lo sviluppo procede per blocchi: un blocco inizia solo quando il precedente è completo e funzionante.
Ogni passo viene approvato prima di scrivere documentazione o codice.

Ogni passo completato corrisponde a una versione `0.<passo>.0`; il passo 9 rilascia la `1.0.0`
([CHANGELOG](../CHANGELOG.md)).

| Passo | Contenuto | Stato |
| --- | --- | --- |
| 0 | Documentazione iniziale, ADR, README, primo commit | Completato |
| 1 | Ambiente Docker, scheletri Laravel e Vue, **login completo** | Completato (0.1.0) |
| 2 | Endpoint e sezione "Impostazioni" per il `su` | Completato (0.2.0) |
| 3 | Anagrafiche: utenti, magazzini, articoli, customer | In corso (3a fatto, 3b in corso) |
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
Ultimo aggiornamento: 2026-12-21 (web 0.2.1, API 0.2.0: passi 1 e 2 completati).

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

- Verifica del front-end: test Vitest, type-check e lint verdi; login, errori, ripristino al
  ricaricamento, tema e logout provati nel browser.

- Passo 2: endpoint `GET/PUT/DELETE /settings` (permesso `manage-settings` per il solo `su`,
  regole di validazione ricavate da `config/myerp.php`), pagina "Impostazioni" con salvataggio
  unico delle modifiche e ripristino del predefinito. Nessuno storico delle modifiche (decisione).

- Interfaccia arricchita (0.2.0): barra di avanzamento e skeleton, menu utente con avatar,
  breadcrumb, menu laterale raggruppato e comprimibile, dashboard con profilo e stato dei moduli,
  versione dell'app visibile; CHANGELOG introdotto.

- Web 0.2.1 (2026-12-21): stili in SCSS con classi `app-*` e componenti condivisi
  (AppLogo, UserAvatar, PageHeader, SectionCard); login immediato senza sessione (indicatore in localStorage).

- Passo 3 approvato (2026-12-21), diviso in 3a (magazzini e utenti), 3b (articoli, categorie,
  assegnazioni), 3c (customer). Decisioni: account e anagrafica separati (`roles`, `users`,
  `user_profiles`), su gestisce admin e admin gestisce agent/operator, password temporanea
  con cambio obbligatorio, solo disattivazione, P.IVA italiana con codice di controllo,
  categorie e unità di misura, `spatie/laravel-query-builder` e `primelocale`.
- 3a-1 back-end verificato: ruoli, profili, cambio password, gestione utenti e magazzini,
  seeder demo; test, Larastan e Pint verdi. Nota: `spatie/laravel-query-builder` 7 vuole filtri
  e ordinamenti come argomenti separati, non come array.
- 3a-2 front-end scritto: `useServerTable` + `AppDataTable` (elenchi lazy con stato nell'URL),
  `FormField` + `useFormErrors`, pagine Utenti e Magazzini con finestre di modifica,
  password temporanea mostrata una volta, pagina "Cambia password" (obbligatoria con
  password temporanea), barra superiore con nome, ruolo ed email, menu "Anagrafiche",
  PrimeVue in italiano con `primelocale`.

- Correzioni 3a (dopo il commit): stile delle tabelle, azioni di riga nel menu a tre pallini,
  pagine di dettaglio con schede e modifica nella pagina, creazione in pagina dedicata.
  Regola dei commit: da qui in poi commit separati per `api` e `web`.

- 3a verificato e committato.
- 3b approvato (2026-12-22): modulo `Catalog` (categorie su un livello, unità di misura gestibili
  con decimali bloccati se usate, articoli con EAN-13 facoltativo, assegnazioni agli agent con
  giacenza massima, un agent alla volta), solo admin; l'agent vede i propri articoli.
  Categorie e unità in finestra, articoli con pagina di dettaglio. Catalogo demo generico.
- 3b-1 API verificate e committate (modulo Catalog, contratti `UserDirectory` estesi, test).
- 3b-2 front-end scritto: modulo `catalog` (Articoli con dettaglio a schede, Categorie e Unità
  in finestra, pannello Assegnazioni riusato nel dettaglio agent, "I miei articoli").
  Codice comune estratto: `resourceApi`, `useActivation`, `useDialogRegistry`,
  `useStatusFilter`, `useQuantity`, classi `app-page`, `app-filters`, `app-form-grid`…

- 3b-2 verificato e committato.
- 3c approvato (2026-12-22): customer creati solo dall'agent, un indirizzo di spedizione,
  email/telefono/note facoltativi, niente codice fiscale; disattivazione solo admin;
  un customer può restare senza agent (lo riassegna l'admin).
- 3c-1 API verificate (modulo Customers, `PartitaIva`, test).
- 3c-2 front-end scritto: modulo `customers` (elenco, creazione per l'agent, dettaglio con
  schede Dati generali e Agent associati per l'admin).

Prossime attività:
1. Verifica di 3c-2 e commit `web`.
2. Chiusura del passo 3: versione 0.3.0 di api e web, CHANGELOG, roadmap, moduli della dashboard.

A ogni passo completato: versione in `web/package.json` e `api/config/myerp.php`, CHANGELOG,
roadmap e stato dei moduli in `web/src/modules/dashboard/data/modules.ts`.

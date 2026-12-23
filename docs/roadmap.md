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
| 3 | Anagrafiche: utenti, magazzini, articoli, customer | Completato (0.3.0) |
| 4 | Stock e movimenti di magazzino | Completato (0.4.0) |
| 5 | Ordini di rifornimento | Completato (0.5.0) |
| 6 | Ordini di prelievo | Completato (0.6.0) |
| 7 | Notifiche, code e job schedulato | Completato in forma ridotta per la demo (web 0.7.0) |
| 8 | CI con GitHub Actions e SAST | Non previsto per la demo |
| 9 | Deploy su Serverplan: branch `release-api` e `release-web`, script di rilascio, guida (ADR 0013, 0016) | Completato (1.0.0) |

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
Ultimo aggiornamento: 2026-12-23 (1.0.0 di API e web: demo pronta per la pubblicazione; passo 7 ridotto per la demo, passo 8 non previsto).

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

- Passo 3 (0.3.0), in tre parti con commit separati per `api` e `web`:
  - 3a utenti e magazzini: account (`users`, `roles`) separato dall'anagrafica (`user_profiles`),
    su gestisce gli admin e admin gestisce agent/operator, password temporanea con cambio
    obbligatorio (middleware `EnsurePasswordChanged`), solo disattivazione, modulo Inventory.
  - 3b catalogo (modulo Catalog, solo admin): categorie, unità di misura con decimali bloccati se
    usate, articoli con EAN-13 facoltativo, assegnazioni agli agent con giacenza massima nei
    decimali dell'unità; l'agent vede "I miei articoli".
  - 3c customer (modulo Customers): creati solo dall'agent, P.IVA italiana verificata e univoca
    (il duplicato non rivela il customer esistente), visibilità ristretta per l'agent,
    disattivazione e agent associati gestiti dall'admin, customer anche senza agent.
  - Front-end: elenchi lazy con stato nell'URL (`useServerTable`, `AppDataTable`), righe cliccabili
    e menu a tre pallini, pagine di dettaglio a schede con modifica nella pagina, creazione in
    pagina dedicata, anagrafiche piccole in finestra. Codice comune: `resourceApi`,
    `useActivation`, `useDetailPage`, `useDialogRegistry`, `useStatusFilter`, `useQuantity`,
    classi globali `app-*`.
  - Dati demo solo di fantasia (la demo è pubblica): vedi "Dati demo" nei requisiti.
  - Note tecniche: `spatie/laravel-query-builder` 7 vuole filtri e ordinamenti come argomenti
    separati; un ordinamento personalizzato va passato come oggetto anche a `defaultSort()`.

- Web 0.3.1: grafica rivista prendendo spunto da un template ERP (layout a pannelli, font Geist,
  tabelle con filtri nel riquadro, stati come etichette tenui); colore principale, icone
  PrimeIcons e schede numeriche invariate (le schede arriveranno con stock e ordini).
- Web 0.3.2: titoli marcati, icone in piastrelle con una tonalità per area, ombre più morbide,
  campi dei dettagli con icona, filtri compatti con "Reimposta filtri" e aggiornamento,
  nuova schermata di avvio; il server di Vite si riavvia da solo quando cambia `package.json`.

- Web 0.3.3 / API 0.3.1: nell'interfaccia "magazzino" diventa "hub" e "customer" diventa "clienti"
  (tabelle, API e codice invariati); testi descrittivi più formali; menu a tendina dei filtri
  allineati ai campi di testo.
- Web 0.3.4: nuova schermata di avvio con la rete di distribuzione animata (sede, tre hub,
  sei clienti, colli in viaggio), nei due temi e nel colore principale scelto; la stessa
  schermata accompagna anche login e logout.

Decisioni già prese per il passo 4 (2026-12-22):
- Giacenza della sede visibile negli articoli (elenco e dettaglio); giacenze degli agent per hub
  visibili all'admin (dettaglio articolo, assegnazioni) e all'agent ("I miei articoli").
- Il rifornimento della sede (carico da fornitori) NON si gestisce: la giacenza iniziale arriva dai
  dati demo; l'admin può fare **rettifiche inventariali** manuali, registrate come movimenti.
- Doppio limite: un ordine di rifornimento dell'agent non può superare né il suo massimo né il
  **disponibile della sede** (es. massimo 120, ordine di 100, disponibile in sede 80 → rifiutato);
  un ordine di prelievo non può superare il disponibile dell'agent nel suo hub.

Decisioni del passo 4 approvate (2026-12-22): rettifica solo sulla sede, con la quantità contata
(il sistema calcola la differenza); causali fisse con nota obbligatoria per "Altro"; pagina delle
giacenze del proprio hub per l'operator (sola lettura); schede numeriche nella dashboard.
Sviluppo in due parti con commit separati: 4a API, 4b front-end.

- Passo 4a (API 0.4.0): tabelle `stock_levels` (sede = hub e agent vuoti, disponibile calcolato
  dal database, vincoli CHECK) e `stock_movements` (sola aggiunta); `StockService` con transazione
  e blocco della riga; endpoint `/stock-levels`, `/stock-movements`, `/stock-adjustments`
  con visibilità per ruolo; giacenza della sede negli articoli e dell'agent nelle assegnazioni;
  contratti `StockDirectory` e `ArticleDirectory`; `Quantity` e `QuantityForUnit` nel Core;
  giacenze iniziali di esempio (`StockSeeder`).

- Passo 4b (web 0.4.0): gruppo di menu "Magazzino" con Giacenze (admin; operator per il proprio
  hub) e Movimenti (admin); schede Giacenze (con la rettifica) e Movimenti nel dettaglio
  dell'articolo; giacenza della sede nell'elenco articoli; giacenza rispetto al massimo in
  "I miei articoli" e nelle assegnazioni; schede numeriche nella dashboard.
- Web 0.4.1: schermata di avvio con lo sfondo uniforme della pagina di login e senza riquadro.

Decisioni del passo 5 approvate (2026-12-22): numero `RIF-<anno>-<progressivo>` assegnato
all'invio; motivo del rifiuto facoltativo; ricevimento sempre completo (demo); eventi di dominio
emessi dopo il commit, ascoltatori e `Idempotency-Key` rimandati al passo 7; colonna "In arrivo"
e schede della dashboard per gli ordini. Sviluppo in due parti: 5a API, 5b front-end.

- Passo 5a (API 0.5.0): modulo Replenishment con ordini, righe e storico dei cambi di stato;
  una sola bozza per agent (indice univoco su colonna calcolata); Actions per invio,
  accettazione, rifiuto, spedizione e ricevimento con `OrderWorkflow`; doppio limite in
  `ReplenishmentLimits`; movimenti di impegno, spedizione e ricevimento tramite il contratto
  `StockLedger`; merce in arrivo nelle assegnazioni (`ReplenishmentDirectory`); ordini di esempio.

- Passo 5b (web 0.5.0): gruppo di menu "Ordini" con i Rifornimenti per agent, admin e operator;
  bozza con gli articoli e la quantità ancora ordinabile; dettaglio con azioni consentite,
  riepilogo, note e cronologia; colonna "In arrivo" in "I miei articoli"; schede della dashboard.

Decisioni del passo 6 approvate (2026-12-23): numero `PRE-<anno>-<progressivo>`; indirizzo di
spedizione copiato nell'ordine; motivo del rifiuto facoltativo; nessun annullamento dopo
l'invio; spedizione sempre completa (demo); parti comuni agli ordini estratte nel Core e nei
componenti condivisi del front-end, con l'adattamento dei rifornimenti. Due parti: 6a API, 6b web.

- Passo 6a (API 0.6.0): `Core\Orders` con le parti comuni (modelli base, `OrderWorkflow`,
  `OrderDrafts`, eccezioni, risorse ed elenchi) e rifornimenti adattati; modulo Fulfillment
  con ordini, righe e storico; impegno all'invio, rilascio al rifiuto e uscita alla spedizione
  tramite `StockLedger`; contratto `CustomerDirectory`; ordini di esempio.

- Passo 6b (web 0.6.0): componenti condivisi degli ordini (`shared/components/orders`,
  `useOrderActions`, `useDraftOrder`, `locales/it/orders.json`) con i rifornimenti adattati;
  voce "Prelievi" per agent, operator e admin, scelta del cliente, schede della dashboard.

Decisione del passo 7 (2026-12-23): per la demo niente email, cron, code, Horizon né
`Idempotency-Key`. Le notifiche sono dimostrative, ricavate dallo stato degli ordini nel
front-end, con una finestra che descrive il flusso previsto in produzione. Gli ADR 0008 e 0013
restano validi e descrivono la soluzione completa da realizzare in caso di messa in produzione:
ascoltatori in coda idempotenti per gli eventi degli ordini, notifiche in-app ed email (tabella
`notifications`, endpoint di lettura), job giornaliero delle spedizioni non ricevute
(`replenishment.unreceived_alert_days`), `Idempotency-Key` sulle API di creazione, Horizon in
sviluppo e cron con `schedule:run` in produzione.

- Web 0.7.0: campanella con le notifiche dimostrative (destinatari per ruolo come da requisiti,
  stato "letta" nel browser, aggiornamento ogni minuto) e finestra del flusso di produzione.
- Web 0.7.1: pagina pubblica "Tecnologie e architettura" (`/about`, modulo `about`) con sette
  sezioni, schemi, tabelle ed esempi di codice reale; link dal login e dal menu utente.

Decisione del passo 8 (2026-12-23): non previsto per la demo, che avrà un'unica installazione
aggiornata a mano. I controlli (Pest, Larastan, Pint, type-check, lint, Vitest) si eseguono in
locale prima di ogni rilascio. In caso di messa in produzione servirebbe un flusso GitHub Actions
su ogni push e pull request con: i controlli delle API su un MySQL di servizio, quelli del
front-end con la build, l'analisi di sicurezza del codice (SAST) e delle dipendenze
(`composer audit`, `npm audit`), e il blocco dell'unione in `main` se un controllo fallisce.

- 1.0.0 (passo 9): due sottodomini (`myerp.appsphere.it`, `myerp-api.appsphere.it`) con CORS e
  indirizzo delle API configurabile; modalità demo con "Accedi come…" (admin, agent, operator;
  super admin escluso), account demo non modificabili e ripristino notturno
  (`myerp:demo-reset` da cron); script `scripts/release.ps1` e guida `docs/deploy.md`.

- API 1.0.1: Faker tra le dipendenze di produzione, necessario ai seeder dei dati demo sul server.

Prossime attività: nessuna pianificata; eventuali correzioni come versioni 1.0.x.

A ogni passo completato: versione in `web/package.json` e `api/config/myerp.php`, CHANGELOG,
roadmap e stato dei moduli in `web/src/modules/dashboard/data/modules.ts`.

# Struttura del front-end (`web/`)

Documento vivo: si aggiorna a ogni modulo sviluppato.
Decisioni di riferimento: ADR 0002 (moduli), 0004 (sessione), 0009 (traduzioni), 0014 e 0017 (PrimeVue e tema).

## Albero

```
web/
├─ index.html                       Punto di ingresso (carica src/app/main.ts)
├─ vite.config.ts                   Alias @ → src, proxy /api → back-end in sviluppo
├─ src/
│  ├─ app/
│  │  ├─ main.ts                    Avvio: plugin, tema, collegamento client HTTP ↔ sessione, mount
│  │  ├─ App.vue                    Sceglie il layout dalla rotta (meta.layout)
│  │  ├─ router.ts                  Rotte dei moduli + guardia unica (sessione, password
│  │                                temporanea, ruoli)
│  │  ├─ navigation.ts              Menu principale a gruppi, filtrato per ruolo
│  │  ├─ version.ts                 Versione dell'app (da package.json, iniettata da Vite)
│  │  ├─ i18n.ts                    vue-i18n: unisce i file di locales/it
│  │  └─ primevue.ts                PrimeVue 4: tema Aura, modalità scura, layer CSS, testi
│  │                                interni in italiano (primelocale), Toast e ConfirmDialog
│  ├─ core/
│  │  ├─ http/
│  │  │  ├─ apiClient.ts            Istanza Axios: Bearer token, refresh su 401, errori in ApiError
│  │  │  ├─ apiError.ts             Errore nel formato uniforme del back-end (ADR 0015)
│  │  │  ├─ resourceApi.ts          Chiamate comuni di un'anagrafica (elenco, dettaglio, creazione,
│  │  │  │                          modifica, attivazione), riusate dai moduli
│  │  │  ├─ requestProgress.ts      Contatore delle richieste in corso (barra di avanzamento)
│  │  │  └─ errorMessage.ts         Messaggio tradotto per codice di errore
│  │  ├─ auth/
│  │  │  ├─ accessToken.ts          Access token solo in memoria
│  │  │  ├─ sessionHint.ts          Indicatore "sessione presente" in localStorage (nessun token)
│  │  │  └─ sessionEvents.ts        Notifica di sessione scaduta
│  │  ├─ navigation/pageTitle.ts    Titolo dinamico dell'ultimo livello del percorso
│  │  └─ theme/useTheme.ts          Modalità chiara/scura e colore principale (localStorage)
│  ├─ layouts/
│  │  ├─ AuthLayout.vue             Pagine di accesso (login, cambio password)
│  │  ├─ PublicLayout.vue           Pagine pubbliche di contenuto (Tecnologie e architettura):
│  │  │                             logo e titolo, ritorno all'accesso o all'app, tema
│  │  └─ AppLayout.vue              Area riservata: menu utente con avatar, breadcrumb (meta.title),
│  │                                menu laterale a gruppi comprimibile, versione dell'app
│  ├─ modules/
│  │  └─ <modulo>/
│  │     ├─ api/                    Chiamate HTTP del modulo
│  │     ├─ components/
│  │     ├─ pages/
│  │     ├─ stores/                 Store Pinia
│  │     ├─ types/                  Tipi TypeScript
│  │     ├─ __tests__/              Test Vitest del modulo
│  │     └─ routes.ts               Rotte del modulo con meta { public, roles, layout }
│  ├─ shared/components/            Componenti comuni: AppLogo, LayoutFooter, UserAvatar, PageHeader, SectionCard,
│  │                                StatusTag, RoleTag, RowActionsMenu, AppDataTable, ThemeControls,
│  │                                TopProgressBar, forms/ (FormField), detail/ (DetailHeader,
│  │                                DetailFields), skeletons/ (SkeletonForm, SkeletonTable)
│  ├─ shared/composables/           useServerTable, useDebouncedFilter, useStatusFilter,
│  │                                useTableFilter, useToggleFilter, useDetailPage,
│  │                                useActivation, useDialogRegistry, useFormErrors,
│  │                                useQuantity, useClipboard, useOrderActions, useDraftOrder
│  ├─ shared/components/orders/     Componenti comuni agli ordini (elenco, dettaglio, righe…)
│  ├─ shared/types/pagination.ts    Tipi degli elenchi paginati e parametri delle richieste
│  ├─ shared/types/orders.ts        Tipi e configurazione comuni agli ordini
│  ├─ shared/utils.ts               Funzioni di utilità (es. iniziali per gli avatar)
│  ├─ locales/it/                   Un file JSON per area: common, auth, errors, settings…
│  └─ assets/styles/                Stili globali SCSS (vedi "Stili")
└─ env.d.ts                         Tipi dei meta delle rotte e delle variabili d'ambiente
```

## Gestione della sessione (ADR 0004)

```
Login ──► access token in memoria + cookie httpOnly del refresh token
   │
   ├─ timer: rinnovo 30 s prima della scadenza ──► /auth/refresh
   ├─ 401 da una chiamata ──► un solo tentativo di rinnovo, poi ripete la richiesta
   ├─ ricaricamento pagina ──► se risulta una sessione (sessionHint) la guardia la ripristina
   │                           dal cookie, mostrando la schermata di avvio; altrimenti login immediato
   └─ rinnovo fallito ──► sessione pulita, ritorno al login con "redirect"
```

- Rinnovo **single-flight**: chiamate contemporanee condividono una sola richiesta.
- Tra **schede diverse** i rinnovi sono serializzati con la Web Locks API: il refresh token
  ruota a ogni uso e due rinnovi simultanei verrebbero letti dal back-end come un riuso.
- Dopo il login si torna alla pagina richiesta in origine; sono accettati solo percorsi interni.
- **Indicatore di sessione**: il cookie del refresh token è `httpOnly` e JavaScript non può
  sapere se esiste. Un indicatore non segreto in `localStorage` (impostato al login e al rinnovo,
  eliminato al logout o alla scadenza) evita di chiamare `/auth/refresh` quando non c'è
  nessuna sessione: la pagina di login compare subito.

## Caricamenti

Due meccanismi complementari:

1. **Barra di avanzamento in alto** (`TopProgressBar`), automatica: gli interceptor del
   client HTTP contano le richieste in corso e la barra compare per qualsiasi chiamata.
   Le pagine non devono fare nulla. Le chiamate in background (es. rinnovo della sessione)
   usano l'opzione `silent: true` e non la mostrano.
2. **Skeleton screen** per il primo caricamento di una pagina: al posto del contenuto
   compare la sua sagoma animata. Componenti base riutilizzabili in `shared/components/skeletons/`:
   `SkeletonForm` (moduli a sezioni) e `SkeletonTable` (elenchi), costruiti sul componente
   `Skeleton` di PrimeVue.

```vue
<SkeletonForm v-if="loading" :sections="2" :rows="3" />
<SkeletonTable v-if="loading" :rows="10" :columns="6" />
```

Le azioni puntuali (salvataggi, ripristini) mostrano lo stato sul pulsante (`:loading`).

## Elenchi e moduli

**Elenchi paginati lato server.** `useServerTable` gestisce pagina, elementi per pagina,
ordinamento e filtri di un elenco e li tiene **nell'URL** (`?page=2&sort=-name&role=agent`):
ricaricamento, link condivisi e pulsanti avanti/indietro riportano allo stesso elenco.
Le richieste usano le convenzioni di `spatie/laravel-query-builder` (`filter[x]`, `sort`,
`per_page`); le risposte arrivate fuori ordine vengono ignorate. `AppDataTable` è il
`DataTable` di PrimeVue in modalità *lazy* collegato a `useServerTable`: skeleton al primo
caricamento, paginatore con riepilogo, messaggio per l'elenco vuoto e per gli errori.
Le colonne si passano nello slot come in un normale `DataTable`.

```ts
const table = useServerTable<Warehouse>({ fetch: warehousesApi.list, filterKeys: ['search', 'is_active'] })
const search = useDebouncedFilter(table, 'search') // ricerca con attesa di 300 ms
```

Righe evidenziate al passaggio del mouse; con `row-to` il clic su una riga apre il
dettaglio (i clic su link, pulsanti e menu della riga eseguono la propria azione).
Le azioni di una riga stanno nel menu a tre pallini (`RowActionsMenu`); le azioni comuni
a elenco e dettaglio di un'entità sono in un composable del modulo
(es. `useUserActions`, `useWarehouseActions`), che fornisce anche le voci del menu.

**Dettaglio.** Ogni entità ha una pagina di dettaglio (`/users/12`) costruita con
`useDetailPage` (caricamento dall'id nell'URL, 404/403 come "non trovato", modalità
modifica in `?edit=1`, nome dell'elemento nel percorso tramite `pageTitle`),
`DetailHeader` (immagine, titolo, informazioni brevi, azioni) e schede (`Tabs` con
classe `app-detail-tabs`); i campi in sola lettura sono mostrati da `DetailFields`.
Le rotte di dettaglio e di creazione indicano la pagina genitore in `meta.parent`
(percorso "Utenti › Mario Rossi" e voce del menu evidenziata).

**Anagrafiche piccole.** Categorie e unità di misura non hanno pagina di dettaglio:
si creano e modificano in una finestra. `useDialogRegistry` raccoglie la logica comune
(apertura della finestra, aggiornamento della riga, menu con modifica e attivazione).
L'attivazione e la disattivazione di qualsiasi anagrafica passano da `useActivation`
(conferma prima di disattivare, messaggi di esito). Le schede di un dettaglio che
contengono un elenco (es. "Assegnazioni") usano `useServerTable` con `syncUrl: false`,
così non toccano l'URL della pagina; la scheda aperta è invece nell'URL (`?tab=`).

**Quantità.** Le API restituiscono le quantità come stringhe con tre decimali; `useQuantity`
le mostra nel formato italiano con al più i decimali dell'unità di misura ("12,5 KG").

**Moduli (form).** La modifica avviene nella pagina di dettaglio, la creazione in una
pagina dedicata (`/users/new`); entrambe usano lo stesso componente di modulo del modulo
(es. `UserForm`). `FormField` mostra etichetta, campo ed errore; `useFormErrors` riporta
sui campi gli errori 422 del back-end, che resta l'unico responsabile della validazione.
Le azioni distruttive o con effetti sugli altri utenti (disattivazione, nuova password)
chiedono conferma con `ConfirmDialog`.

## Stili

SCSS (compilatore `sass-embedded`). Il foglio principale `assets/styles/main.scss` è l'unico
punto di ingresso degli stili globali e importa i parziali:

| File | Contenuto |
| --- | --- |
| `_variables.scss` | Variabili SCSS: breakpoint, raggi, misure ricorrenti |
| `_mixins.scss` | `mobile`, `reduced-motion`, `focus-ring` |
| `_tokens.scss` | Variabili CSS dell'app (`--app-background`, `--app-surface`, `--app-border`) |
| `_base.scss` | Font, `box-sizing`, `body` |
| `_components.scss` | Classi riutilizzabili: `.app-card`, `.app-muted`, `.app-section-title`, `.app-icon-badge` (`--sm`, `--neutral`), `.app-divided` |

Regole:
- Un blocco usato in più pagine va nel foglio principale (classe `app-*`) o diventa un
  componente condiviso se ripete anche il markup.
- Lo stile specifico di un componente resta nel componente: `<style scoped lang="scss">`,
  annidato, con variabili e mixin importati da `@use '@/assets/styles/variables' as *`
  e `@use '@/assets/styles/mixins' as *`.
- Colori solo tramite variabili del tema (`--p-*`) e dell'app (`--app-*`), mai valori fissi.


**Aspetto (web 0.3.1 e 0.3.2).** Layout "a pannelli": menu laterale e barra superiore sono riquadri
separati (bordo `--app-border`, ombra `--app-shadow`, raggio 8 px) su sfondo `--app-background`;
titoli nel colore `--app-heading`. Font Geist variabile (`@fontsource-variable/geist`, licenza
OFL), testo di base a 14 px. Le tabelle ricevono ricerca e filtri nello slot `toolbar` di
`AppDataTable`, dentro il riquadro. Le icone delle sezioni stanno in piastrelle
(`.app-icon-badge`, varianti `--sm` e `--lg`) colorate secondo la tonalità dell'area
(`.app-tone-blue|orange|purple|teal|green|red|slate`): `PageHeader` e `SectionCard`
accettano le proprietà `icon` e `tone`. I filtri a scelta usano `useTableFilter`, un valore
calcolato sullo stato dell'elenco: seguono sempre l'URL e si azzerano con "Reimposta filtri".
Gli interruttori sì/no (es. "Solo esauriti") usano `useToggleFilter`; i controlli che governano
più filtri insieme (es. il periodo dei movimenti, `date_from` e `date_to`) usano `setFilters`
di `useServerTable`, che li applica in un solo passaggio.

**Giacenze (web 0.4.0).** Il modulo `stock` offre componenti riusati anche dal catalogo:
`StockLevelsTable` e `StockMovementsTable` funzionano come pagina (stato nell'URL, filtri) o
come scheda di un articolo (`articleId`, stato in memoria); `StockAdjustmentDialog` è la
rettifica inventariale della sede; `AvailableQuantity` mostra il disponibile ("Esaurito" a
zero) e `StockGauge` la giacenza di un agent rispetto al massimo. Le schede numeriche della
dashboard (`useDashboardStats`) contano i totali degli elenchi esistenti con i filtri adatti
e portano a quegli elenchi.

**Ordini (web 0.5.0–0.6.0).** Rifornimenti (`replenishment`) e prelievi (`picking`) condividono
componenti e componibili: `shared/components/orders` (elenco `OrderListTable`, dettaglio
`OrderDetail`, stato, righe, finestra delle righe, note, cronologia, pulsanti delle azioni,
rifiuto), `useOrderActions` (azioni con conferma) e `useDraftOrder` (bozza unica), con i tipi in
`shared/types/orders.ts` e i testi comuni in `locales/it/orders.json`. Ogni modulo fornisce solo
la propria configurazione (`config.ts`: testi, stati, pulsanti, chiamate, rotte), i limiti delle
righe, gli articoli proponibili e le parti proprie (il cliente dei prelievi). I pulsanti
dipendono dalle azioni consentite (`actions`) che il back-end indica in ogni ordine.

**Notifiche dimostrative (web 0.7.0).** Il modulo `notifications` ricava le notifiche dallo
stato degli ordini recenti visibili all'utente (`notificationsStore`, destinatari per ruolo
come da requisiti) e conserva le lette nel browser; `NotificationBell` sta nella barra in alto
e `ProductionFlowDialog` descrive il flusso previsto in produzione (ADR 0008, 0013).

## Convenzioni
- Codice in inglese, commenti TSDoc dettagliati in italiano su ogni funzione, composable e store.
- Componenti in PascalCase, composable `useXxx`, store `useXxxStore`.
- **Nessun testo nei template**: sempre chiavi di traduzione (`auth.login.submit`).
- Le pagine non chiamano Axios direttamente: passano da `modules/<modulo>/api`.
- Colori solo tramite variabili del tema (`--p-*`, `--app-*`), mai valori fissi.
- Accesso alle rotte dichiarato con `meta.roles`, verificato da un'unica guardia.

## Strumenti

| Strumento | Comando (da `MyERP`) |
| --- | --- |
| Server di sviluppo | `docker compose up -d node` → http://localhost:5173 |
| Test (Vitest) | `docker compose run --rm node npm run test:unit -- --run` |
| Controllo dei tipi | `docker compose run --rm node npm run type-check` |
| Lint (Oxlint + ESLint) | `docker compose run --rm node npm run lint` |

## Moduli presenti

| Modulo | Stato |
| --- | --- |
| core (http, auth, theme) | Completato |
| auth (login, sessione) | Completato |
| dashboard (vuota) | Completato |
| settings (Impostazioni, solo `su`) | Completato |
| auth: cambio password (obbligatorio con password temporanea) | Completato |
| users (Utenti: `su` e `admin`) | Completato |
| warehouses (Magazzini: solo `admin`) | Completato |
| catalog (Articoli, Categorie, Unità di misura, Assegnazioni: `admin`; I miei articoli: `agent`) | Completato |
| customers (Customer: `agent` crea e vede i propri, `admin` vede tutti e gestisce stato e agent associati) | Completato |
| about (pagina pubblica "Tecnologie e architettura", `/about`) | Completato |
| auth: "Accedi come…" nel login con la modalità demo del back-end (`DemoLoginButtons`) | Completato |

Indirizzo delle API: `/api/v1` in sviluppo (proxy di Vite); in produzione `VITE_API_BASE_URL`
da `web/.env.production` (API su un altro sottodominio). `public/.htaccess` rimanda a
`index.html` ogni indirizzo che non è un file, per il router di Vue.

## Pagina "Tecnologie e architettura" (modulo `about`)

Pagina pubblica, raggiungibile senza accesso, che descrive il progetto per sezioni
(`/about/overview`, `/about/frontend`, `/about/backend`, `/about/data`, `/about/orders`,
`/about/security`, `/about/quality`). Link dal pannello di presentazione accanto al login
(`modules/auth/components/ProjectPanel.vue`, testi in `auth.project.*`) e dal menu utente
dell'area riservata.

```
modules/about/
├─ sections.ts             Unica fonte della struttura: sezioni, blocchi, icone, tonalità
├─ routes.ts               Una rotta figlia per sezione (meta public, layout "public")
├─ config.ts               Indirizzo del repository (VITE_REPOSITORY_URL) e della documentazione
├─ pages/AboutPage.vue     Menu delle sezioni con l'indice dei blocchi + sezione corrente
├─ pages/sections/         Un componente per sezione: compone i blocchi
├─ components/             AboutHero, AboutBlock, AboutText, AboutCode, AboutTree, AboutTable,
│                          AboutSteps, AboutDocs, AboutDiagram
├─ components/diagrams/    Schemi SVG e HTML (moduli, livelli, giacenze, stati degli ordini…)
├─ content/                Esempi di codice per sezione (estratti dal codice reale, ridotti)
├─ composables/            useAboutContent: elenchi e righe dalle traduzioni
└─ utils/highlight.ts      Evidenziazione della sintassi, senza librerie esterne
```

- **Testi**: tutti in `locales/it/about.json`, sotto la chiave della sezione e del blocco
  (`about.<sezione>.<blocco>.nav|title|text|points`). Paragrafi e punti sono elenchi; la
  formattazione ammessa è `**grassetto**` e `` `codice` ``, resa da `AboutText` senza `v-html`.
- **Blocchi**: `AboutBlock` disegna intestazione, contenuto (slot, a tutta larghezza) e punti
  chiave su due colonne. Per aggiungerne uno: voce in `sections.ts`, testi, blocco nella sezione.
- **Codice**: gli esempi vanno a capo invece di scorrere; le descrizioni accanto ai percorsi
  sono in `about.code.*`. Se il codice originale cambia, l'esempio va aggiornato.
- **Stati degli ordini**: disegnati con `OrderStatusTag` e la configurazione reale dei moduli
  rifornimenti e prelievi, così restano allineati all'applicazione.

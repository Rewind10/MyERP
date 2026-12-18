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
│  │  ├─ router.ts                  Rotte dei moduli + guardia unica (sessione, ruoli)
│  │  ├─ navigation.ts              Menu principale a gruppi, filtrato per ruolo
│  │  ├─ version.ts                 Versione dell'app (da package.json, iniettata da Vite)
│  │  ├─ i18n.ts                    vue-i18n: unisce i file di locales/it
│  │  └─ primevue.ts                PrimeVue 4 con tema Aura, modalità scura, layer CSS
│  ├─ core/
│  │  ├─ http/
│  │  │  ├─ apiClient.ts            Istanza Axios: Bearer token, refresh su 401, errori in ApiError
│  │  │  ├─ apiError.ts             Errore nel formato uniforme del back-end (ADR 0015)
│  │  │  ├─ requestProgress.ts      Contatore delle richieste in corso (barra di avanzamento)
│  │  │  └─ errorMessage.ts         Messaggio tradotto per codice di errore
│  │  ├─ auth/
│  │  │  ├─ accessToken.ts          Access token solo in memoria
│  │  │  └─ sessionEvents.ts        Notifica di sessione scaduta
│  │  └─ theme/useTheme.ts          Modalità chiara/scura e colore principale (localStorage)
│  ├─ layouts/
│  │  ├─ AuthLayout.vue             Pagine pubbliche (login), con versione nel piè di pagina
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
│  ├─ shared/components/            Componenti comuni: ThemeControls, TopProgressBar,
│  │                                skeletons/ (SkeletonForm, SkeletonTable)
│  ├─ shared/utils.ts               Funzioni di utilità (es. iniziali per gli avatar)
│  ├─ locales/it/                   Un file JSON per area: common, auth, errors, settings…
│  └─ assets/styles/main.css        Stili globali basati sulle variabili del tema (--p-*)
└─ env.d.ts                         Tipi dei meta delle rotte
```

## Gestione della sessione (ADR 0004)

```
Login ──► access token in memoria + cookie httpOnly del refresh token
   │
   ├─ timer: rinnovo 30 s prima della scadenza ──► /auth/refresh
   ├─ 401 da una chiamata ──► un solo tentativo di rinnovo, poi ripete la richiesta
   ├─ ricaricamento pagina ──► la guardia del router ripristina la sessione dal cookie
   └─ rinnovo fallito ──► sessione pulita, ritorno al login con "redirect"
```

- Rinnovo **single-flight**: chiamate contemporanee condividono una sola richiesta.
- Tra **schede diverse** i rinnovi sono serializzati con la Web Locks API: il refresh token
  ruota a ogni uso e due rinnovi simultanei verrebbero letti dal back-end come un riuso.
- Dopo il login si torna alla pagina richiesta in origine; sono accettati solo percorsi interni.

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

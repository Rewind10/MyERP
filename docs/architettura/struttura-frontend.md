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
│  │  ├─ navigation.ts              Voci del menu principale, filtrate per ruolo
│  │  ├─ i18n.ts                    vue-i18n: unisce i file di locales/it
│  │  └─ primevue.ts                PrimeVue 4 con tema Aura, modalità scura, layer CSS
│  ├─ core/
│  │  ├─ http/
│  │  │  ├─ apiClient.ts            Istanza Axios: Bearer token, refresh su 401, errori in ApiError
│  │  │  ├─ apiError.ts             Errore nel formato uniforme del back-end (ADR 0015)
│  │  │  └─ errorMessage.ts         Messaggio tradotto per codice di errore
│  │  ├─ auth/
│  │  │  ├─ accessToken.ts          Access token solo in memoria
│  │  │  └─ sessionEvents.ts        Notifica di sessione scaduta
│  │  └─ theme/useTheme.ts          Modalità chiara/scura e colore principale (localStorage)
│  ├─ layouts/
│  │  ├─ AuthLayout.vue             Pagine pubbliche (login)
│  │  └─ AppLayout.vue              Area riservata: barra superiore, menu per ruolo, logout
│  ├─ modules/
│  │  └─ <modulo>/
│  │     ├─ api/                    Chiamate HTTP del modulo
│  │     ├─ components/
│  │     ├─ pages/
│  │     ├─ stores/                 Store Pinia
│  │     ├─ types/                  Tipi TypeScript
│  │     ├─ __tests__/              Test Vitest del modulo
│  │     └─ routes.ts               Rotte del modulo con meta { public, roles, layout }
│  ├─ shared/components/            Componenti comuni (es. ThemeControls)
│  ├─ locales/it/                   Un file JSON per area: common, auth, errors…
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
| core (http, auth, theme) | Completato (in verifica) |
| auth (login, sessione) | Completato (in verifica) |
| dashboard (vuota) | Completato (in verifica) |

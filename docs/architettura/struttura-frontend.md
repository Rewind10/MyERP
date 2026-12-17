# Struttura del front-end (`web/`)

Documento vivo: si aggiorna a ogni modulo sviluppato.
Decisioni di riferimento: ADR 0002 (moduli), 0004 (sessione), 0009 (traduzioni), 0014 (PrimeVue).

## Albero

```
web/
├─ src/
│  ├─ app/
│  │  ├─ main.ts                    Avvio: Pinia, router, i18n, PrimeVue
│  │  ├─ App.vue
│  │  ├─ router.ts                  Unisce le rotte dei moduli, guardie di autenticazione e ruolo
│  │  ├─ i18n.ts                    Configurazione vue-i18n
│  │  └─ primevue.ts                Tema e locale italiano di PrimeVue
│  ├─ core/
│  │  ├─ http/                      Istanza Axios, interceptor (Bearer, refresh su 401), mappatura errori
│  │  ├─ auth/                      Token in memoria, pianificazione del refresh, ripristino sessione
│  │  └─ errors/                    Gestione centralizzata degli errori per `code` (ADR 0015)
│  ├─ layouts/
│  │  ├─ AuthLayout.vue             Pagine pubbliche (login)
│  │  └─ AppLayout.vue              Area riservata: menu per ruolo, header, logout
│  ├─ modules/
│  │  └─ <modulo>/                  auth, catalog, customers, inventory, replenishment, fulfillment
│  │     ├─ api/                    Chiamate HTTP del modulo
│  │     ├─ components/
│  │     ├─ composables/
│  │     ├─ pages/
│  │     ├─ stores/                 Store Pinia
│  │     ├─ types/                  Tipi TypeScript
│  │     └─ routes.ts               Rotte del modulo con meta { roles: [...] }
│  ├─ shared/                       Componenti, composable, utility e tipi comuni
│  ├─ locales/it/                   Un file JSON per modulo + common.json
│  └─ assets/styles/
├─ tests/unit/                      Test Vitest, stessa struttura di src/
└─ vite.config.ts                   Proxy /api → back-end in sviluppo
```

## Convenzioni
- Codice in inglese, commenti TSDoc dettagliati in italiano su ogni funzione, composable e store.
- Componenti in PascalCase, composable `useXxx`, store `useXxxStore`.
- **Nessun testo nei template**: sempre chiavi di traduzione (`auth.login.submit`).
- Le pagine non chiamano Axios direttamente: passano da `modules/<modulo>/api`.
- Accesso alle rotte dichiarato con `meta.roles`, verificato da un'unica guardia.

## Moduli presenti

| Modulo | Stato |
| --- | --- |
| core (http, auth) | Pianificato – passo 1 |
| auth (login, layout) | Pianificato – passo 1 |

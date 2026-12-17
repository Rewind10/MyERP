# 0009 – Convenzioni: codice, commenti e traduzioni

- **Stato:** Accettato
- **Data:** 2026-12-16

## Decisione
- **Codice in inglese**: nomi di classi, funzioni, variabili, tabelle, colonne ed endpoint.
- **Commenti in italiano**, tecnici e dettagliati:
  - un blocco PHPDoc/TSDoc per **ogni classe e funzione** (scopo, parametri, valore di ritorno, eccezioni);
  - commenti nei punti particolari: chiamate ai service, transazioni e lock, regole di dominio, scelte non ovvie.
- **Nessun testo nelle view o nei component**: bottoni, etichette, messaggi e alert passano da
  vue-i18n (`web/src/locales/it.json`), organizzati per modulo.
- **Messaggi del back-end** (validazione, errori delle API) tramite i file di traduzione di Laravel (`lang/it`).
- Lingua supportata: **solo italiano**; la struttura permette di aggiungerne altre senza modificare il codice.
- Stile: Laravel Pint (PSR-12) per PHP, ESLint + Prettier per TypeScript/Vue, regole in `.editorconfig`.

## Conseguenze
- Codice leggibile a livello internazionale, documentazione interna dettagliata.
- Le traduzioni mancanti vanno intercettate (warning di vue-i18n in sviluppo).

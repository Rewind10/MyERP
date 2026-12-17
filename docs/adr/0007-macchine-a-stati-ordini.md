# 0007 – Macchine a stati degli ordini

- **Stato:** Accettato
- **Data:** 2026-12-16

## Contesto
Gli ordini hanno stati e passaggi consentiti diversi per ruolo; passaggi non validi non devono essere possibili.

## Decisione
- Stati come **enum PHP** con la mappa delle transizioni consentite definita nell'enum stesso.
- Ogni transizione è un'**Action** dedicata (es. `SubmitReplenishmentOrder`) che verifica
  stato, permessi e regole di stock, poi esegue le modifiche in transazione.
- Transizione non valida → eccezione di dominio tradotta in HTTP `409 Conflict`.
- Storico dei cambi di stato (stato precedente, nuovo stato, utente, data) in tabella dedicata.

Rifornimento: `draft → submitted → accepted | rejected`, `accepted → shipped → received`.
Prelievo: `draft → submitted → in_preparation → prepared → shipped`, `submitted → rejected`.

Vincolo: una sola bozza per agent per ciascun tipo di ordine.

## Alternative considerate
- **Pacchetti state machine (es. spatie/laravel-model-states):** utili con molte transizioni;
  qui un enum è sufficiente e più leggibile.

## Conseguenze
- Regole di flusso centralizzate e testabili.
- Ogni transizione genera un evento di dominio (ADR 0008).

# 0006 – Modello dello stock: giacenza, impegnato, movimenti

- **Stato:** Accettato
- **Data:** 2026-12-16

## Contesto
Ordini concorrenti non devono poter usare gli stessi pezzi; ogni variazione di stock deve essere tracciabile.

## Decisione
- Tabella delle giacenze per **ubicazione (sede o magazzino) + agent + articolo** con
  `on_hand` (giacenza) e `reserved` (impegnato); `disponibile = on_hand − reserved`.
- Tabella dei **movimenti** in sola aggiunta: tipo, quantità, ubicazione, agent, articolo,
  riferimento all'ordine, utente, data. È la traccia di audit dello stock.
- Ogni variazione avviene in **transazione** con `SELECT … FOR UPDATE` sulle righe di giacenza,
  acquisite in ordine di id per evitare deadlock.
- Vincoli `CHECK` a database: `on_hand ≥ 0`, `reserved ≥ 0`, `reserved ≤ on_hand`.
- La merce "in transito" si ricava dagli ordini di rifornimento in stato spedito.
- La sede centrale è la riga con hub e agent vuoti. L'unicità usa colonne calcolate
  (vuoto → 0), perché MySQL non considera duplicati i NULL di un indice univoco; anche il
  disponibile è una colonna calcolata dal database, per filtrare e ordinare.
- Le quantità si calcolano in millesimi interi (`Core\Support\Quantity`), mai in virgola mobile.

## Alternative considerate
- **Solo movimenti (giacenza calcolata come somma):** massima coerenza, ma letture costose.
- **Locking ottimistico (colonna version):** adatto a bassa contesa; il lock pessimistico è
  più semplice da ragionare per le quantità.

## Conseguenze
- Giacenza sempre ricostruibile e verificabile dai movimenti.
- Le operazioni sullo stock sono coperte da test di concorrenza.

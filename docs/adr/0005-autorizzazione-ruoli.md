# 0005 – Autorizzazione: ruoli e Policies

- **Stato:** Accettato
- **Data:** 2026-12-16

## Contesto
Quattro ruoli con permessi diversi e vincoli sui dati (un agent vede solo i propri, un operator
solo il proprio magazzino). Vale il principio del privilegio minimo.

## Decisione
- Ruoli: `su`, `admin`, `agent`, `operator`; un ruolo per utente.
- `su` è unico, creato da seeder, ed è l'unico a gestire le impostazioni di sistema.
- Due livelli di controllo:
  1. **Gates/middleware di ruolo** per l'accesso alle aree (es. impostazioni solo `su`).
  2. **Policies** per l'accesso ai singoli record (es. ordine visibile solo all'agent proprietario,
     all'operator del magazzino e all'admin).
- Le query di elenco sono sempre filtrate per ambito (scope Eloquent), non solo i dettagli.

## Alternative considerate
- **spatie/laravel-permission:** permessi granulari configurabili, utili se i ruoli diventassero
  dinamici; oggi i ruoli sono fissi e le Policies bastano.

## Conseguenze
- Autorizzazione esplicita e testabile per ogni endpoint.
- Se in futuro servissero permessi configurabili, si potrà introdurre spatie/laravel-permission con un nuovo ADR.

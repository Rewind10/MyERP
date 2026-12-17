# 0003 – Database MySQL 8

- **Stato:** Accettato (integrato da 0013)
- **Data:** 2026-12-16

## Contesto
Serve un database relazionale con transazioni, lock di riga e piani di esecuzione analizzabili.

## Decisione
MySQL 8.4 (LTS) con motore InnoDB, eseguito in Docker.

## Alternative considerate
- **PostgreSQL:** funzionalità più ricche (indici parziali, tipi avanzati), ma MySQL è già conosciuto a fondo.
- **SQL Server:** non idiomatico nell'ecosistema Laravel.

## Conseguenze
- `SELECT … FOR UPDATE` e transazioni InnoDB per la gestione dello stock (ADR 0006).
- `EXPLAIN ANALYZE` per documentare i piani di esecuzione in `docs/database/`.
- Assenza di indici parziali: i vincoli come "una sola bozza per agent" si implementano con
  colonna generata + indice univoco o con controllo applicativo sotto lock.

# MyERP – API

Back-end di MyERP in Laravel 13. Documentazione del progetto, avvio dell'ambiente
e convenzioni nel [README principale](../README.md) e in [docs/](../docs/README.md).

## Comandi utili

Da eseguire dalla radice del repository, con i container avviati:

| Comando | Descrizione |
| --- | --- |
| `docker compose exec php php artisan test` | Test (Pest) |
| `docker compose exec php composer analyse` | Analisi statica (Larastan) |
| `docker compose exec php composer lint` | Verifica dello stile (Pint) |
| `docker compose exec php ./vendor/bin/pint` | Correzione automatica dello stile |

Struttura del codice: [docs/architettura/struttura-backend.md](../docs/architettura/struttura-backend.md).

# 0013 – Deploy della demo su hosting condiviso Serverplan

- **Stato:** Accettato
- **Data:** 2026-12-16
- **Integra:** ADR 0003, 0008, 0012
- **Integrato da:** ADR 0016 (strategia di rilascio)

## Contesto
La demo finale sarà pubblicata su un hosting condiviso Serverplan, in un sottodominio di
appsphere.it. Su hosting condiviso non sono disponibili Docker né processi sempre attivi
(supervisor, Horizon); Redis potrebbe non essere disponibile e il database può essere MariaDB.

## Decisione
- **Sviluppo:** ambiente completo in Docker (MySQL 8.4, Redis, Mailpit).
- **Produzione:** Laravel caricato come applicazione PHP, front-end Vue compilato (file statici).
- **Driver scelti da configurazione (`.env`)**, mai scritti nel codice:

| Componente | Sviluppo | Produzione |
| --- | --- | --- |
| Code | `redis` | `database` |
| Cache (incluse le impostazioni, ADR 0012) | `redis` | `database` o `file` |
| Email | Mailpit | SMTP dell'hosting |

- **Processi in background in produzione:** un cron ogni minuto esegue `php artisan schedule:run`;
  lo scheduler lancia `queue:work --stop-when-empty` e il job giornaliero delle spedizioni non ricevute.
- **Horizon** solo in sviluppo (dashboard delle code).
- **Compatibilità del database:** si usano solo funzionalità comuni a MySQL 8 e MariaDB
  (transazioni, `SELECT … FOR UPDATE`, vincoli `CHECK`, colonne generate); la versione del
  database di produzione va verificata prima del primo deploy.
- **Domini:** front-end e API sullo stesso dominio registrabile (appsphere.it), così il cookie
  `SameSite=Strict` del refresh token resta valido. Se le API stanno in un sottodominio separato,
  servono CORS con credenziali e il dominio del cookie configurati da `.env`.

## Alternative considerate
- **VPS con Docker anche in produzione:** ambienti identici, ma costi e gestione maggiori.

## Conseguenze
- Il codice non dipende da Redis né da processi persistenti.
- La strategia di rilascio è definita nell'ADR 0016; la guida operativa sarà scritta nel passo 9 della roadmap.

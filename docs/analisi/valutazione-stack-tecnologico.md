# MyERP – Valutazione dello stack tecnologico

- **Data:** 2026-12-15

Stack: Vue 3 (Composition API) + TypeScript per il front-end, Laravel 13 / PHP per il back-end.

Ogni tecnologia è legata a una funzionalità concreta dell'ERP e le scelte rilevanti sono
registrate negli ADR (`docs/adr/`), con contesto, alternative e conseguenze.

## Laravel

- **Service Provider e DI**: interfacce con implementazioni alternative registrate nel container
  (es. numerazione documenti, servizi esterni reali o simulati nei test).
- **Service Layer e SOLID**: casi d'uso implementati come Action classes
  (`CreateSalesOrder`, `RecordStockMovement`); niente repository sopra Eloquent senza necessità.
- **Queue, Events e Listeners**: Redis con Horizon in sviluppo per il monitoraggio di code, tentativi e job falliti.
- **API e autenticazione**: Sanctum.
- **Testing**: Pest.

## DevOps

- **CI/CD** con GitHub Actions: Pint, Larastan, ESLint, vue-tsc, test.
- **Terraform** e **Blue/Green deployment**: valutati ed esclusi dall'ambiente attuale (ADR 0011).
  Per il Blue/Green il punto critico sono le migrazioni compatibili all'indietro (pattern expand/contract),
  perché durante il passaggio le due versioni condividono lo stesso database.

## Database

- **MySQL 8**, con analisi dei piani di esecuzione tramite `EXPLAIN ANALYZE`.
- **Transazioni e locking**: aggiornamento delle giacenze con ordini concorrenti tramite
  `lockForUpdate()`; in alternativa locking ottimistico con colonna `version`.
- **Repliche**: configurazione read/write di Laravel con opzione `sticky`.
- **Connection pooling**: PHP-FPM non gestisce un pool di connessioni; servono ProxySQL oppure
  Laravel Octane con worker persistenti.

## Architettura

- **Monolite modulare** come base (Anagrafiche, Vendite, Acquisti, Magazzino) con confini netti;
  un eventuale microservizio estratto (es. notifiche) solo quando giustificato.
- **Event-driven**: eventi di dominio tra i moduli; affidabilità tramite transactional outbox.
- **Idempotenza**: header `Idempotency-Key` sulle POST critiche, retry con backoff sui job,
  circuit breaker verso i servizi esterni.
- **Caching**: Redis con strategia di invalidazione esplicita.

## Sicurezza

- **Authorization**: Policies e Gates.
- **Least Privilege**: anche fuori dal codice; l'utente database dell'applicazione non esegue DDL.
- **XSS**: Vue esegue l'escape di default; attenzione a `v-html` e header CSP.
- **SAST/DAST**: Larastan/PHPStan, Semgrep, `composer audit` e `npm audit` in pipeline; OWASP ZAP per il DAST.

## Componenti aggiuntivi

- **Docker Compose** per l'ambiente locale.
- **Osservabilità**: log strutturati, Laravel Pulse o Telescope.
- **Audit trail** delle modifiche.
- **Test del front-end**: Vitest.
- **Documentazione API** OpenAPI (Scribe).

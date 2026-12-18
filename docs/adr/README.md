# Architecture Decision Records

Ogni decisione architetturale rilevante è registrata in un file numerato.
Un ADR accettato non si modifica: se la decisione cambia si scrive un nuovo ADR
che lo sostituisce e si aggiorna lo stato del precedente.

Per crearne uno nuovo: copiare [0000-template.md](0000-template.md) con il numero successivo.

| N. | Titolo | Stato | Data |
| --- | --- | --- | --- |
| 0001 | [Monorepo per API, front-end, infrastruttura e documentazione](0001-monorepo.md) | Accettato | 2026-12-15 |
| 0002 | [Monolite modulare e confini tra moduli](0002-monolite-modulare.md) | Accettato | 2026-12-16 |
| 0003 | [Database MySQL 8](0003-database-mysql.md) | Accettato (integrato da 0013) | 2026-12-16 |
| 0004 | [Autenticazione con access token e refresh token](0004-autenticazione-access-refresh-token.md) | Accettato | 2026-12-16 |
| 0005 | [Autorizzazione: ruoli e Policies](0005-autorizzazione-ruoli.md) | Accettato | 2026-12-16 |
| 0006 | [Modello dello stock: giacenza, impegnato, movimenti](0006-modello-stock.md) | Accettato | 2026-12-16 |
| 0007 | [Macchine a stati degli ordini](0007-macchine-a-stati-ordini.md) | Accettato | 2026-12-16 |
| 0008 | [Eventi di dominio, code e outbox](0008-eventi-code-outbox.md) | Accettato (integrato da 0013) | 2026-12-16 |
| 0009 | [Convenzioni: codice, commenti e traduzioni](0009-convenzioni-codice-i18n.md) | Accettato | 2026-12-16 |
| 0010 | [Strategia di test](0010-strategia-test.md) | Accettato | 2026-12-16 |
| 0011 | [Tecnologie escluse dalla versione demo](0011-esclusioni-demo.md) | Accettato | 2026-12-16 |
| 0012 | [Impostazioni di sistema parametrizzate](0012-impostazioni-parametrizzate.md) | Accettato (integrato da 0013) | 2026-12-16 |
| 0013 | [Deploy della demo su hosting condiviso Serverplan](0013-deploy-hosting-condiviso.md) | Accettato (integrato da 0016) | 2026-12-16 |
| 0014 | [Libreria UI: PrimeVue](0014-libreria-ui-primevue.md) | Accettato (integrato da 0017) | 2026-12-16 |
| 0015 | [Convenzioni delle API REST](0015-convenzioni-api.md) | Accettato | 2026-12-16 |
| 0016 | [Strategia di rilascio: branch separati per API e front-end](0016-strategia-rilascio-branch-separati.md) | Accettato | 2026-12-16 |
| 0017 | [Tema dell'interfaccia e versione di PrimeVue](0017-tema-interfaccia-primevue-4.md) | Accettato | 2026-12-18 |

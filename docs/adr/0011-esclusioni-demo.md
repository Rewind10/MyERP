# 0011 – Tecnologie escluse dalla versione demo

- **Stato:** Accettato
- **Data:** 2026-12-16

## Contesto
MyERP è una demo eseguita in locale con Docker. Alcune tecnologie hanno senso solo con un
ambiente di produzione reale.

## Decisione
Sono escluse dall'implementazione:
- **Terraform** (infrastruttura cloud come codice);
- **Blue/Green deployment**;
- **Repliche del database** e **connection pooling** (ProxySQL).

## Come verrebbero introdotte in produzione
- **Terraform:** rete, database gestito, Redis e container definiti come codice, con state remoto.
- **Blue/Green:** due ambienti dietro un load balancer; migrazioni compatibili all'indietro
  (pattern expand/contract) perché entrambe le versioni condividono il database.
- **Repliche:** configurazione read/write di Laravel con opzione `sticky`.
- **Pooling:** ProxySQL davanti a MySQL, oppure Laravel Octane con worker persistenti.

## Conseguenze
- La cartella `infra/terraform/` viene rimossa dalla struttura del repository.

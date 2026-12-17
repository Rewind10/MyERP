# 0001 – Monorepo per API, front-end, infrastruttura e documentazione

- **Stato:** Accettato
- **Data:** 2026-12-15

## Contesto
MyERP è composto da un back-end Laravel e da un front-end Vue 3. Documentazione,
ADR, pipeline CI/CD, Docker Compose e Terraform riguardano entrambe le parti.
Il progetto deve essere facile da consultare e da avviare per chi lo valuta.

## Decisione
Un unico repository Git nella cartella `MyERP`, con `api/` e `web/` come sottocartelle
indipendenti, più `infra/`, `docs/` e `.github/workflows/` condivisi.

Lo sviluppo resta separato: `api/` e `web/` si aprono in due finestre VS Code distinte,
ciascuna con le proprie impostazioni ed estensioni.

## Alternative considerate
- **Due repository separati (API e WEB):** rispecchiano team distinti, ma costringono a
  duplicare o collocare arbitrariamente ADR, pipeline e infrastruttura; una funzionalità
  che tocca entrambe le parti richiede due commit e due PR.

## Conseguenze
- Modifiche atomiche: un commit/PR per funzionalità che tocca API e front-end.
- Una sola pipeline CI/CD con filtri sui percorsi (`api/**`, `web/**`) per eseguire solo i job necessari.
- Un solo `docker compose up` per avviare l'intero sistema.
- Richiede disciplina sui confini: `api/` e `web/` non condividono codice direttamente,
  comunicano solo tramite API REST.

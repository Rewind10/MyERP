# 0016 – Strategia di rilascio: branch separati per API e front-end

- **Stato:** Accettato
- **Data:** 2026-12-16
- **Integra:** ADR 0013

## Contesto
La demo è pubblicata su hosting condiviso con accesso SSH (ADR 0013). Il branch `main` contiene
solo sorgenti; i file compilati (`dist` del front-end, `vendor` di produzione delle API) non vanno
versionati in `main`. Capita spesso di dover aggiornare solo il front-end (es. un bugfix) senza
toccare le API, e viceversa.

## Decisione
- Due branch **orfani** (senza la storia di `main`), che contengono solo file pronti per la produzione:

| Branch | Contenuto (alla radice del branch) | Tag |
| --- | --- | --- |
| `release-api` | Laravel pronto: codice di `api/` con `vendor` di produzione, senza test, `.env`, `node_modules` | `api-vX.Y.Z` |
| `release-web` | Contenuto di `web/dist` | `web-vX.Y.Z` |

- I due branch hanno versioni **indipendenti** (SemVer) e si rilasciano separatamente.
- **Rilascio manuale**, senza GitHub Actions, dal PC di sviluppo:
  1. una sola volta, due worktree collegati ai branch orfani:
     `git worktree add --orphan -b release-api ..\MyERP-release-api` e
     `git worktree add --orphan -b release-web ..\MyERP-release-web`;
  2. a ogni rilascio: build (`npm run build` oppure copia di `api/` + `composer install --no-dev --optimize-autoloader`
     nella copia), commit, tag, `git push origin <branch> --tags`.
  Lo script `scripts/release.ps1 -Part api|web` automatizza questi passi (guida: `docs/deploy.md`).
- **Sul server** (SSH) due cloni a branch singolo:
  - `git clone --branch release-api --single-branch … myerp-api` → sottodominio API su `myerp-api/public`;
  - `git clone --branch release-web --single-branch … myerp-web` → sottodominio front-end su `myerp-web`.
  Aggiornamento: `git pull`; per le API anche `php artisan migrate --force`, `config:cache`, `route:cache`.
- **Accesso del server a GitHub** tramite deploy key in sola lettura.
- **Compatibilità tra le parti:**
  - entro `/api/v1` le API evolvono solo in modo retrocompatibile (aggiunte, pattern expand/contract);
    una modifica incompatibile richiede `/api/v2` (ADR 0015);
  - il messaggio di commit di ogni rilascio `release-web` indica la versione minima delle API richiesta.
- **Rollback:** sul server `git checkout <tag precedente>` nel clone interessato
  (per le API, le migrazioni vanno valutate caso per caso).

## Alternative considerate
- **Un solo branch `release`:** rilasci sempre coerenti, ma ogni bugfix del front-end rilascia anche le API.
- **`dist` versionato in `main`:** diff illeggibili, conflitti di merge, rischio di build non allineata ai sorgenti.
- **GitHub Actions con deploy via SSH:** automatico, ma si preferisce mantenere il controllo manuale; resta un'evoluzione possibile.

## Conseguenze
- Rilasci indipendenti e piccoli; `main` resta pulito.
- Sul server non servono Node né Composer.
- Va mantenuta la disciplina sulla compatibilità delle API tra versioni.

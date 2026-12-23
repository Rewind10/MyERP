# MyERP

Gestionale web per la distribuzione di merce da una **sede centrale** a una rete di **hub**
territoriali, dove gli agent gestiscono la propria giacenza e servono i propri clienti.
Copre il ciclo completo della merce con due flussi: **ordini di rifornimento** (agent → sede) e
**ordini di prelievo** (agent → hub → cliente), con giacenze sempre coerenti e movimenti tracciati.

Front-end in **Vue 3 + TypeScript** e API REST in **Laravel 13**, entrambi organizzati per moduli
di dominio.

## Demo online

**[https://myerp.appsphere.it](https://myerp.appsphere.it)**

- Nessuna registrazione: nella pagina di accesso si entra con i pulsanti **"Accedi come…"**
  (Admin, Agent, Operator).
- Dati di fantasia, ripristinati ogni notte: si può provare liberamente ogni funzione.
- La pagina **[Tecnologie e architettura](https://myerp.appsphere.it/about)** descrive struttura
  del progetto e scelte tecniche, con schemi ed esempi di codice.

Dettagli funzionali in [requisiti funzionali](docs/analisi/requisiti-funzionali.md).

## Ruoli

| Ruolo | Descrizione |
| --- | --- |
| `su` | Super admin: configura le impostazioni di sistema |
| `admin` | Sede centrale: anagrafiche, stock centrale, gestione ordini di rifornimento |
| `agent` | Ordina alla sede e invia prelievi verso i customer |
| `operator` | Riceve la merce e lavora gli ordini di prelievo del proprio magazzino |

## Stack

| Area | Tecnologie |
| --- | --- |
| Front-end | Vue 3 (Composition API), TypeScript, PrimeVue 4 (tema Aura), Pinia, vue-i18n, Axios |
| Back-end | Laravel 13, PHP 8.4, Sanctum |
| Database e code | MySQL 8.4 (MariaDB 11 in produzione), Redis (in sviluppo) |
| Infrastruttura | Docker (sviluppo), hosting condiviso Serverplan (demo) |
| Test | Pest, Vitest |

## Struttura del repository

```
MyERP/
├─ api/                  Back-end Laravel (moduli in app/Modules)
├─ web/                  Front-end Vue 3 + TypeScript (moduli in src/modules)
├─ infra/
│  └─ docker/            Dockerfile e configurazioni dei container
├─ docs/
│  ├─ adr/               Architecture Decision Records
│  ├─ analisi/           Requisiti e valutazioni
│  ├─ architettura/      Schemi, moduli, flussi a eventi
│  ├─ api/               Catalogo degli endpoint
│  ├─ database/          Modello dati, indici, piani di esecuzione
│  └─ roadmap.md         Stato di avanzamento
└─ .github/workflows/    Pipeline CI/CD (non prevista per la demo, vedi roadmap)
```

## Avvio rapido (sviluppo)

Requisito: Docker Desktop.

```
copy .env.example .env
docker compose up -d --build
```

| Servizio | Indirizzo |
| --- | --- |
| API (Nginx + PHP 8.4) | http://localhost:8080 |
| Front-end (Vite) | http://localhost:5173 |
| MySQL 8.4 | localhost:3307 |
| Mailpit | http://localhost:8025 |

Le porte si modificano nel file `.env` della radice.

## Sviluppo

`api/` e `web/` si aprono in due finestre VS Code separate; il repository Git è unico
e sta nella cartella principale (vedi [ADR 0001](docs/adr/0001-monorepo.md)).

Impostazione VS Code consigliata (impostazioni utente), per usare il repository
della cartella superiore senza conferme:

```json
"git.openRepositoryInParentFolders": "always"
```

Convenzioni: codice in inglese, commenti in italiano, nessun testo nelle view
(vedi [ADR 0009](docs/adr/0009-convenzioni-codice-i18n.md)).

Messaggi di commit secondo [Conventional Commits](https://www.conventionalcommits.org/),
con l'ambito della parte modificata:

```
feat(api): endpoint di login con refresh token
fix(web): redirect dopo il logout
docs: nuovo ADR
chore(docker): aggiornamento immagine PHP
```

## Versioni

Schema `0.<passo della roadmap>.<correzione>` fino alla `1.0.0` del rilascio della demo.
Le novità di ogni versione sono nel [CHANGELOG](CHANGELOG.md).

## Documentazione

Indice completo in [docs/README.md](docs/README.md).

## Stato del progetto

Versione **1.0.1** delle API e **1.0.0** del front-end, pubblicata come demo su
https://myerp.appsphere.it (accesso con i pulsanti "Accedi come…"). Rilascio e installazione: [docs/deploy.md](docs/deploy.md).

Storia delle versioni: login completo, sezione Impostazioni e
anagrafiche (utenti, hub, catalogo con assegnazioni agli agent, clienti), con la grafica
rivista nelle versioni 0.3.1–0.3.4 del front-end (passi 1, 2 e 3); la versione 0.4.0 aggiunge
giacenze, movimenti, rettifiche inventariali della sede e schede numeriche nella dashboard (passo 4);
la versione 0.5.0 aggiunge gli ordini di rifornimento (passo 5), la 0.6.0 gli ordini di
prelievo (passo 6); il front-end 0.7.0 le notifiche dimostrative (passo 7, ridotto per la demo) e la 0.7.1 la pagina
pubblica "Tecnologie e architettura" (`/about`), che descrive progetto, struttura e scelte tecniche.
Il passo 8 (CI) non è previsto per la demo; la 1.0.0 (passo 9) aggiunge la modalità demo e il
rilascio sull'hosting. Dettagli in [roadmap](docs/roadmap.md).

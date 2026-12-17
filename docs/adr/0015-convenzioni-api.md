# 0015 – Convenzioni delle API REST

- **Stato:** Accettato
- **Data:** 2026-12-16

## Contesto
Gli endpoint verranno aggiunti modulo per modulo; servono regole stabili e uniformi.
L'elenco degli endpoint è un documento vivo: [docs/api/endpoints.md](../api/endpoints.md).

## Decisione
- **Prefisso e versione:** `/api/v1`.
- **Risorse** al plurale in kebab-case: `/replenishment-orders`, `/stock-levels`.
- **Azioni di dominio** come sotto-risorse in `POST`: `/replenishment-orders/{id}/submit`.
- **Autenticazione:** header `Authorization: Bearer <access token>` (ADR 0004).
- **Risposta di successo:** `{ "data": …, "meta": … }`, prodotta da API Resources.
- **Risposta di errore:** `{ "error": { "code": "…", "message": "…", "details": { … } } }`,
  con `message` tradotto (ADR 0009) e `code` stabile, utilizzabile dal front-end.

| HTTP | Uso |
| --- | --- |
| 401 | Non autenticato o token scaduto |
| 403 | Autenticato ma non autorizzato |
| 404 | Risorsa inesistente o non visibile all'utente |
| 409 | Transizione di stato non valida o conflitto |
| 422 | Errore di validazione |
| 429 | Troppe richieste |

- **Paginazione:** `?page=1&per_page=25` (massimo configurabile); dati di paginazione in `meta`.
- **Filtri e ordinamento:** `?filter[agent_id]=5&sort=-created_at`.
- **Date:** ISO 8601 in UTC.
- **Idempotenza:** header `Idempotency-Key` sulle creazioni critiche (ADR 0008).
- **Documentazione:** specifica OpenAPI generata con Scribe dal codice.

## Conseguenze
- Front-end con un unico gestore degli errori basato su `code`.
- Ogni nuovo endpoint segue queste regole e viene aggiunto a `docs/api/endpoints.md`.

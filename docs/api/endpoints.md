# Catalogo degli endpoint

Documento vivo: ogni endpoint viene aggiunto quando è sviluppato.
Regole comuni (prefisso `/api/v1`, formato risposte ed errori): [ADR 0015](../adr/0015-convenzioni-api.md).

## Autenticazione (modulo Identity)

| Metodo | Percorso | Ruoli | Descrizione | Stato |
| --- | --- | --- | --- | --- |
| POST | `/auth/login` | pubblico | Login: restituisce l'access token e imposta il cookie del refresh token | Pianificato |
| POST | `/auth/refresh` | pubblico (cookie) | Ruota il refresh token e restituisce un nuovo access token | Pianificato |
| POST | `/auth/logout` | autenticato | Revoca l'access token e la famiglia di refresh token | Pianificato |
| GET | `/auth/me` | autenticato | Utente corrente con ruolo | Pianificato |

## Impostazioni (Core)

| Metodo | Percorso | Ruoli | Descrizione | Stato |
| --- | --- | --- | --- | --- |
| GET | `/settings` | su | Elenco delle impostazioni | Rimandato |
| PUT | `/settings/{key}` | su | Modifica di un'impostazione | Rimandato |

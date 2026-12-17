# Catalogo degli endpoint

Documento vivo: ogni endpoint viene aggiunto quando è sviluppato.
Regole comuni (prefisso `/api/v1`, formato risposte ed errori): [ADR 0015](../adr/0015-convenzioni-api.md).

## Autenticazione (modulo Identity)

| Metodo | Percorso | Ruoli | Descrizione | Stato |
| --- | --- | --- | --- | --- |
| POST | `/auth/login` | pubblico | Login: restituisce l'access token e imposta il cookie del refresh token | Implementato |
| POST | `/auth/refresh` | pubblico (cookie) | Ruota il refresh token e restituisce un nuovo access token | Implementato |
| POST | `/auth/logout` | autenticato | Revoca l'access token e la famiglia di refresh token; elimina il cookie | Implementato |
| GET | `/auth/me` | autenticato | Utente corrente con ruolo | Implementato |

### Dettaglio

**`POST /auth/login`** – corpo: `{ "email": "…", "password": "…" }`

Risposta 200 (il refresh token è solo nel cookie `myerp_refresh`, `HttpOnly`, `SameSite=Strict`, `Path=/api/v1/auth`):
```json
{
  "data": {
    "access_token": "1|…",
    "token_type": "Bearer",
    "expires_in": 300,
    "user": { "id": 1, "name": "…", "email": "…", "role": "admin" }
  }
}
```

| Errore | HTTP | `code` |
| --- | --- | --- |
| Campi mancanti o non validi | 422 | `validation_failed` |
| Email o password errate | 401 | `invalid_credentials` |
| Utente disattivato | 403 | `account_disabled` |
| Troppi tentativi (`details.retry_after_seconds`) | 429 | `login_locked` |

**`POST /auth/refresh`** – nessun corpo, usa il cookie. Risposta 200 come il login, con un nuovo cookie.
Errore 401 `invalid_refresh_token` (cookie assente, scaduto o revocato; il riuso di un token già ruotato revoca l'intera sessione). In caso di errore il cookie viene eliminato.

**`POST /auth/logout`** – header `Authorization: Bearer …`. Risposta 204, cookie eliminato.

**`GET /auth/me`** – header `Authorization: Bearer …`. Risposta 200 `{ "data": { "id", "name", "email", "role" } }`.

## Impostazioni (Core)

| Metodo | Percorso | Ruoli | Descrizione | Stato |
| --- | --- | --- | --- | --- |
| GET | `/settings` | su | Elenco delle impostazioni | Rimandato |
| PUT | `/settings/{key}` | su | Modifica di un'impostazione | Rimandato |

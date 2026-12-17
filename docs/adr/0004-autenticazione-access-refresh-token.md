# 0004 – Autenticazione con access token e refresh token

- **Stato:** Accettato
- **Data:** 2026-12-16

## Contesto
Requisito: sessione rinnovata con un refresh ogni 5 minuti, tempi configurabili da impostazioni.
Sanctum in modalità SPA usa la sessione e non prevede refresh token.

## Decisione
- **Access token**: token Sanctum (personal access token) con scadenza breve, default **5 minuti**.
  Il front-end lo tiene **solo in memoria** (mai in localStorage) e lo invia nell'header `Authorization: Bearer`.
- **Refresh token**: stringa casuale opaca, salvata a database **solo come hash**, inviata in un
  cookie `httpOnly`, `Secure`, `SameSite=Strict`, con `path` limitato agli endpoint di autenticazione.
- **Rotazione**: a ogni refresh il token usato viene revocato e sostituito da uno nuovo della stessa famiglia.
- **Rilevamento riuso**: se viene presentato un refresh token già revocato, l'intera famiglia
  viene revocata e l'utente deve rifare il login.
- **Front-end**: interceptor Axios che rinnova il token prima della scadenza e, su `401`,
  ritenta una sola volta; una sola richiesta di refresh alla volta anche con chiamate concorrenti.
- **Logout**: revoca dell'access token e della famiglia di refresh token.
- **Login**: rate limiting sui tentativi.
- **Parametri** (default in `config`, sovrascrivibili dalle impostazioni, ADR 0012):
  durata access token, durata refresh token, tentativi di login consentiti.

## Alternative considerate
- **Sessione SPA Sanctum:** semplice e sicura, ma senza refresh token.
- **Laravel Passport (OAuth2):** refresh token nativi, ma pensato per client di terzi e più pesante.
- **JWT stateless:** revoca difficile senza una blacklist lato server.

## Conseguenze
- Tabella `refresh_tokens` (utente, famiglia, hash, scadenza, revoca, token sostitutivo).
- Access token mai persistito nel browser: mitigazione contro il furto tramite XSS.
- Più logica rispetto alla sessione SPA, ma interamente coperta da test.

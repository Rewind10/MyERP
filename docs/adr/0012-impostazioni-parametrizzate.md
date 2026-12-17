# 0012 – Impostazioni di sistema parametrizzate

- **Stato:** Accettato (integrato da 0013)
- **Data:** 2026-12-16

## Contesto
Durate dei token, soglie e limiti non devono essere scritti nel codice: in futuro saranno
modificabili da una sezione "Impostazioni" riservata al `su`.

## Decisione
- Tabella `settings` (chiave, valore, tipo, gruppo) con valori di default definiti in `config`.
- Servizio `SettingsService` tipizzato: legge prima dal database, altrimenti usa il default;
  valori in cache su Redis, invalidata a ogni modifica.
- Modifiche consentite solo al ruolo `su`, validate per tipo e intervallo, registrate con utente e data.

Impostazioni iniziali:

| Chiave | Default |
| --- | --- |
| `auth.access_token_ttl_minutes` | 5 |
| `auth.refresh_token_ttl_hours` | 12 |
| `auth.max_login_attempts` | 5 |
| `replenishment.unreceived_alert_days` | 3 |

## Conseguenze
- Nessun valore operativo scritto nel codice.
- La sezione "Impostazioni" del front-end potrà essere aggiunta senza modificare la logica.

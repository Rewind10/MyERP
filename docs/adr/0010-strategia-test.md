# 0010 – Strategia di test

- **Stato:** Accettato
- **Data:** 2026-12-16

## Decisione
- **Back-end: Pest.**
  - Feature test per ogni endpoint: autenticazione, autorizzazione per ruolo, validazione, risposta.
  - Unit test per Actions e regole di dominio (transizioni di stato, limite di giacenza massima).
  - Test di concorrenza sullo stock (impegni contemporanei sugli stessi pezzi).
  - Test architetturali per verificare i confini tra moduli (ADR 0002).
- **Front-end: Vitest** per composable, store e servizi (in particolare il refresh del token).
- Database di test MySQL dedicato in Docker.
- I test girano nella pipeline CI.

## Conseguenze
- Copertura concentrata sulle parti a rischio (sicurezza, stock, transizioni) invece che su numeri di copertura.

# 0014 – Libreria UI: PrimeVue

- **Stato:** Accettato (integrato da 0017)
- **Data:** 2026-12-16

## Contesto
Un ERP è fatto soprattutto di tabelle con filtri, ordinamento e paginazione, form e dialog.

## Decisione
PrimeVue come libreria di componenti, in modalità "styled" con un tema personalizzato.
I testi interni dei componenti (es. etichette di paginazione e filtri) sono configurati in italiano
tramite il locale di PrimeVue, coerente con vue-i18n (ADR 0009).

## Alternative considerate
- **Vuetify:** completa, ma legata allo stile Material Design.
- **Tailwind con componenti propri:** massima libertà, ma tabelle avanzate da scrivere da zero.

## Conseguenze
- DataTable con filtri e paginazione lato server disponibile da subito.
- Componenti importati singolarmente per contenere la dimensione del bundle.

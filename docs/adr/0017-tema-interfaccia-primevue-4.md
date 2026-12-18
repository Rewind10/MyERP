# 0017 – Tema dell'interfaccia e versione di PrimeVue

- **Stato:** Accettato
- **Data:** 2026-12-18
- **Integra:** ADR 0014

## Contesto
Si vuole un'interfaccia con modalità chiara/scura e colore principale selezionabile.
PrimeVue offre più temi (Aura, Lara, Nora, Material). Dalla versione 5 PrimeVue è passata
da licenza MIT a una licenza propria (PrimeUI) con chiave obbligatoria e rinnovo annuale
anche per l'uso gratuito; senza chiave valida può comparire un avviso di licenza.

## Decisione
- **PrimeVue 4** (serie 4.5, licenza MIT), vincolata con `^4.5.5`, e `@primeuix/themes` 2.x,
  la serie compatibile. Il passaggio alla 5 richiederebbe un nuovo ADR.
- **Tema Aura**, predefinito e più diffuso in PrimeVue 4.
- **Modalità scura** tramite la classe `app-dark` su `<html>` (`darkModeSelector`).
- **Colore principale** a scelta tra verde (palette `emerald` di Aura), blu e indaco,
  applicato al volo con `updatePrimaryPalette`, senza ricaricare la pagina.
- **Preferenze salvate solo nel browser** (`localStorage`), valide anche nella pagina di login;
  nessun dato sul back-end.
- Stili di PrimeVue in un layer CSS dedicato (`cssLayer`), così gli stili dell'applicazione
  hanno la precedenza senza `!important`.

## Alternative considerate
- **PrimeVue 5:** più recente, ma con chiave di licenza da gestire e rinnovare.
- **Tema Lara:** tema storico della versione 3, meno attuale.
- **Preferenze salvate sull'utente (database):** valide su più dispositivi, ma richiedono
  un endpoint in più; non necessario.

## Conseguenze
- I componenti dell'applicazione usano solo le variabili CSS del tema (`--p-*`):
  cambiano automaticamente con modalità e colore.
- Le preferenze non seguono l'utente su altri browser o dispositivi.

# Changelog

Tutte le modifiche rilevanti di MyERP sono registrate in questo file.
Formato basato su [Keep a Changelog](https://keepachangelog.com/it-IT/1.1.0/).

**Schema delle versioni:** `0.<passo della roadmap>.<correzione>` fino alla `1.0.0`,
che corrisponde al rilascio della demo (passo 9). La versione minore sale a ogni passo
completato; la correzione sale per interventi senza nuove funzionalità.
API (`api/config/myerp.php`) e front-end (`web/package.json`) hanno versioni proprie
perché si rilasciano separatamente (ADR 0016); la versione minore resta allineata al passo.

## [web 0.2.1] – 2026-12-21

### Modificato
- Stili del front-end riscritti in SCSS: foglio principale diviso in parziali (variabili,
  mixin, variabili CSS del tema, base, classi riutilizzabili `app-*`) e stili dei componenti
  in SCSS annidato e `scoped`.
- Nuovi componenti condivisi al posto di markup ripetuto: `AppLogo`, `UserAvatar`,
  `PageHeader`, `SectionCard`. Nessun cambiamento visivo.

### Corretto
- All'apertura dell'app senza sessione la pagina di login compare subito: il ripristino
  della sessione viene tentato solo se nel browser risulta un accesso precedente
  (indicatore in `localStorage`, senza token). Durante il ripristino compare una
  schermata di avvio invece di una pagina vuota.

## [0.2.0] – 2026-12-18

### Aggiunto
- Sezione "Impostazioni" riservata al super admin: elenco, modifica e ripristino del
  valore predefinito (`GET/PUT/DELETE /api/v1/settings`).
- Barra di avanzamento in cima alla pagina per tutte le richieste e skeleton screen
  per il primo caricamento delle pagine.
- Menu utente con avatar (profilo, aspetto, logout), percorso di navigazione (breadcrumb),
  menu laterale raggruppato e comprimibile, versione dell'applicazione visibile.
- Dashboard con scheda di benvenuto, profilo e stato dei moduli dell'ERP.
- Icone nei campi del login e nelle impostazioni.

### Modificato
- Configurazione di OPcache in sviluppo: tempi di risposta ridotti su Docker per Windows.
- Rilevamento delle modifiche ai file del front-end tramite polling in Docker.

### Corretto
- Durata dell'access token (`expires_in`) arrotondata al secondo.

## [0.1.0] – 2026-12-18

### Aggiunto
- Ambiente di sviluppo Docker (PHP 8.4, Nginx, MySQL 8.4, Redis, Mailpit, Node).
- Back-end Laravel 13 a moduli: impostazioni di sistema parametrizzate e formato
  uniforme degli errori.
- Autenticazione con access token (5 minuti) e refresh token ruotato in cookie httpOnly,
  rilevamento del riuso, blocco dopo i tentativi falliti.
- Front-end Vue 3 + TypeScript con PrimeVue 4 (tema Aura): login, area riservata per ruolo,
  modalità chiara/scura e colore principale a scelta.

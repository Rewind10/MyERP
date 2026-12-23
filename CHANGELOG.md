# Changelog

Tutte le modifiche rilevanti di MyERP sono registrate in questo file.
Formato basato su [Keep a Changelog](https://keepachangelog.com/it-IT/1.1.0/).

**Schema delle versioni:** `0.<passo della roadmap>.<correzione>` fino alla `1.0.0`,
che corrisponde al rilascio della demo (passo 9). La versione minore sale a ogni passo
completato; la correzione sale per interventi senza nuove funzionalità.
API (`api/config/myerp.php`) e front-end (`web/package.json`) hanno versioni proprie
perché si rilasciano separatamente (ADR 0016); la versione minore resta allineata al passo.

## [API 1.0.1] – 2026-12-23

### Corretto
- `fakerphp/faker` spostato tra le dipendenze di produzione: i seeder dei dati demo usano le
  factory anche sul server (dove il ripristino notturno ricrea i dati), e senza Faker il
  seed si interrompeva con "Call to undefined function fake()".

## [web 1.0.0] – 2026-12-23

### Aggiunto
- **Accedi come…**: nella pagina di login, con la modalità demo attiva sul back-end, un pulsante
  per ogni account demo (Admin, Agent, Operator) con il nome dell'utente e la descrizione del
  ruolo; accesso senza password, con la stessa schermata di avvio del login.
- Indirizzo delle API configurabile con `VITE_API_BASE_URL` (`web/.env.production` per la demo,
  API su `myerp-api.appsphere.it`); in sviluppo resta `/api/v1`.
- `public/.htaccess` per Apache: HTTPS obbligatorio, ogni indirizzo interno restituisce
  l'applicazione, cache degli asset.

### Modificato
- Aspetto dei ruoli (colore, icona, tonalità) in `shared/roleAppearance.ts`, usato da `RoleTag`
  e dai pulsanti "Accedi come…".
- Login: un'unica funzione per l'accesso con password e quello demo (schermata di avvio,
  ritorno alla pagina richiesta, errori).

## [API 1.0.0] – 2026-12-23

### Aggiunto
- **Modalità demo** (`DEMO_MODE`, `DEMO_ROLES`, config `myerp.demo`): `GET /auth/demo-accounts`
  e `POST /auth/demo-login` (accesso senza password con l'utente principale del ruolo, limitato
  per IP); il super admin non è mai un account demo.
- Account demo non modificabili con la modalità demo attiva: cambio password, password
  temporanea, attivazione/disattivazione e modifica rispondono 403 `demo_account_locked`.
- Comando `php artisan myerp:demo-reset` per il cron notturno: ricrea database e dati demo e
  svuota la cache; rifiutato senza modalità demo.
- CORS (`config/cors.php`) con le origini da `CORS_ALLOWED_ORIGINS` e il cookie del refresh
  token tra i due sottodomini.
- `.env.production.example` per l'hosting condiviso (cache su file, code sincrone, cookie sicuro).

### Rilascio
- Script `scripts/release.ps1 -Part api|web`: controlli nei container, build nei branch orfani
  `release-api` / `release-web`, tag `api-vX.Y.Z` / `web-vX.Y.Z` e push (ADR 0016).
- Guida `docs/deploy.md`: database, cloni, sottodomini, `.env`, cron, aggiornamenti, ritorno
  alla versione precedente.

## [web 0.7.1] – 2026-12-23

### Aggiunto
- Pagina pubblica **Tecnologie e architettura** (`/about`), raggiungibile dal login e dal menu
  utente dell'area riservata. Sette sezioni con indirizzo
  proprio: Panoramica, Front-end, Back-end, Dati e giacenze, Ordini, Sicurezza, Qualità e
  rilascio. Ogni sezione ha un'introduzione e blocchi con schemi, tabelle, strutture delle
  cartelle ed esempi di codice reale colorati, con i punti chiave su due colonne; il menu
  laterale mostra l'indice dei blocchi della sezione aperta.
- Layout `public` (`PublicLayout`) per le pagine pubbliche di contenuto: logo e titolo, ritorno
  all'accesso o all'applicazione in base alla sessione, controlli del tema.
- Login su due colonne: accanto al riquadro di accesso il pannello "Architettura e stack
  tecnologico" (`auth/components/ProjectPanel.vue`) con descrizione, punti di forza, tecnologie
  e collegamento alla pagina; sul telefono il pannello va sotto l'accesso.
- Variabile facoltativa `VITE_REPOSITORY_URL` per l'indirizzo del repository mostrato nella pagina.

### Modificato
- Piè di pagina dei layout pubblici estratto in `shared/components/LayoutFooter.vue`.

## [web 0.7.0] – 2026-12-23

### Aggiunto
- **Notifiche dimostrative**: campanella nella barra in alto con il numero delle non lette e il
  pannello delle ultime notifiche, ricavate dallo stato attuale degli ordini visibili
  all'utente, con gli stessi destinatari previsti per le notifiche reali; il clic apre l'ordine.
  Lo stato "letta" resta nel browser; aggiornamento ogni minuto.
- Finestra "Come funzionerebbe in produzione", con il flusso previsto: eventi di dominio dopo il
  commit, ascoltatori in coda idempotenti, notifiche in-app ed email, cron con scheduler,
  worker della coda e controllo giornaliero delle spedizioni non ricevute.

### Note
- Passo 7 ridotto per la demo: ascoltatori, email, code, job schedulato e `Idempotency-Key` non
  sono implementati; la soluzione completa resta descritta negli ADR 0008 e 0013.

## [web 0.6.0] – 2026-12-23

### Aggiunto
- Voce **Prelievi** nel gruppo Ordini:
  - **agent**: "Nuovo prelievo" chiede il cliente e apre la bozza; articoli scelti tra quelli
    con disponibile nella propria giacenza, quantità oltre il disponibile evidenziate, cliente
    modificabile nella bozza, invio all'hub;
  - **operator**: avvio della preparazione, preparato, spedizione al cliente e rifiuto finché
    l'ordine è inviato;
  - **admin**: consultazione.
- Dettaglio del prelievo con il cliente e l'indirizzo di spedizione, articoli, riepilogo delle
  date, note e cronologia.
- Movimenti: tipi per impegno, rilascio e spedizione dei prelievi.
- Dashboard: prelievi in corso (admin, agent) e da preparare (operator).

### Modificato
- Parti comuni agli ordini estratte in componenti condivisi (`shared/components/orders`:
  elenco, dettaglio, stato, righe, finestra delle righe, note, cronologia, azioni, rifiuto) e
  componibili (`useOrderActions`, `useDraftOrder`); i rifornimenti li usano con lo stesso
  comportamento. Testi comuni in `locales/it/orders.json`.

## [API 0.6.0] – 2026-12-23

### Aggiunto
- Ordini di prelievo (modulo Fulfillment): bozza dell'agent per un suo cliente attivo, con righe
  e note (una sola per agent); invio con numero `PRE-<anno>-<progressivo>`, indirizzo di
  spedizione copiato dal cliente e merce impegnata nella giacenza dell'agent; lavorazione
  dell'operator dell'hub (avvio della preparazione, preparato, spedizione completa) e rifiuto
  finché l'ordine è inviato, con la merce che torna disponibile.
- Limite: ogni riga non può superare il disponibile dell'agent; si possono prelevare anche
  articoli non più assegnati.
- Movimenti di magazzino per impegno, rilascio e uscita dei prelievi, con il riferimento all'ordine.
- Contratto `CustomerDirectory` del modulo Customers.
- Ordini di prelievo di esempio in tutti gli stati.

### Modificato
- Parti comuni agli ordini estratte in `Core\Orders` (stato, flusso con storico ed eventi,
  numerazione, bozza unica, risorse ed elenchi); gli ordini di rifornimento le usano senza
  cambiare comportamento.
- Le operazioni di magazzino degli ordini condividono un'unica procedura (`StockService`).

## [web 0.5.0] – 2026-12-23

### Aggiunto
- Gruppo di menu **Ordini** con la voce **Rifornimenti**: elenco degli ordini con ricerca per
  numero e filtro per stato (anche "In corso"); per l'admin filtri per agent e hub.
- **Agent**: "Nuovo ordine" apre la bozza (o quella già esistente); aggiunta e modifica degli
  articoli con la quantità ancora ordinabile, righe oltre il limite evidenziate, note, invio
  alla sede ed eliminazione della bozza.
- **Admin**: accettazione, rifiuto con motivo facoltativo e spedizione; **operator**: conferma
  del ricevimento. Ogni azione chiede conferma e compare solo quando è consentita.
- Dettaglio dell'ordine con stato, articoli, riepilogo delle date, note e cronologia dei passaggi.
- "I miei articoli": colonna **In arrivo** con la merce degli ordini in corso.
- Movimenti: nuovi tipi per impegno, spedizione e ricevimento dei rifornimenti.
- Dashboard: ordini da valutare e da spedire (admin), ordini in corso (agent), ordini da
  ricevere (operator).

## [API 0.5.0] – 2026-12-22

### Aggiunto
- Ordini di rifornimento (modulo Replenishment): bozza dell'agent con righe e note (una sola per
  agent), invio con numero `RIF-<anno>-<progressivo>`, accettazione o rifiuto dell'admin (motivo
  facoltativo), spedizione e ricevimento completo da parte dell'operator dell'hub.
- Doppio limite all'invio e all'accettazione: giacenza massima dell'agent (giacenza + in arrivo +
  richiesta) e disponibile della sede; il dettaglio della bozza indica quanto è ancora ordinabile.
- Movimenti di magazzino per impegno (accettazione), uscita dalla sede (spedizione) e carico
  nell'hub (ricevimento), con il riferimento all'ordine.
- Storico dei cambi di stato ed eventi di dominio inviati dopo il commit; azioni consentite
  all'utente in ogni ordine (`actions`).
- Visibilità per ruolo: l'agent i propri ordini, l'admin tutti tranne le bozze, l'operator quelli
  destinati al proprio hub dalla spedizione in poi.
- Merce in arrivo (`incoming`) nelle assegnazioni e in "I miei articoli".
- Ordini di esempio in tutti gli stati.

### Modificato
- Le operazioni di magazzino bloccano più righe di giacenza sempre in ordine di id.

## [web 0.4.1] – 2026-12-22

### Modificato
- Schermata di avvio: sfondo uniforme, lo stesso della pagina di login, senza aloni né griglia;
  la rete di distribuzione e i testi non sono più racchiusi in un riquadro con bordo e ombra.

## [web 0.4.0] – 2026-12-22

### Aggiunto
- Gruppo di menu **Magazzino** con le pagine **Giacenze** (admin: sede e hub, filtri per
  ubicazione, hub, agent ed esauriti; operator: il proprio hub suddiviso per agent, in sola
  lettura) e **Movimenti** (admin: filtri per ubicazione, tipo, causale e periodo).
- Dettaglio dell'articolo: scheda **Giacenze** con giacenza, impegnato e disponibile della sede,
  **rettifica inventariale** (quantità contata con anteprima della differenza, causale, nota) e
  giacenze degli agent negli hub; scheda **Movimenti** con lo storico dell'articolo.
- Elenco degli articoli con giacenza e disponibile della sede; "Esaurito" evidenziato in rosso.
- "I miei articoli" e assegnazioni: giacenza dell'agent rispetto al massimo con una barra di
  riempimento, impegnato e disponibile; filtro "Solo esauriti".
- Dashboard con schede numeriche cliccabili: per l'admin articoli attivi, esauriti in sede e
  rettifiche degli ultimi 7 giorni; per l'agent articoli assegnati ed esauriti.

### Modificato
- `useServerTable` applica più filtri in un solo passaggio (`setFilters`); nuovo `useToggleFilter`
  per gli interruttori sì/no degli elenchi.

## [API 0.4.0] – 2026-12-22

### Aggiunto
- Giacenze per ubicazione (sede centrale o hub suddiviso per agent) con giacenza, impegnato e
  disponibile; vincoli a database su quantità negative e impegnato oltre la giacenza.
- Registro dei movimenti di magazzino in sola aggiunta; ogni variazione passa da un unico
  servizio, in transazione e con la riga bloccata.
- Rettifica inventariale della sede (solo admin): si indica la quantità contata, con causale e
  nota; non si scende sotto l'impegnato.
- Endpoint `/stock-levels` e `/stock-movements` con visibilità per ruolo (admin tutto, agent le
  proprie giacenze, operator il proprio hub) e `/stock-adjustments`.
- Giacenza della sede negli articoli; giacenza dell'agent nelle assegnazioni e in "I miei
  articoli", con filtro degli esauriti e ordinamento per disponibile.
- Dati di esempio: giacenza iniziale della sede per ogni articolo (due esauriti) e giacenze degli
  agent negli hub entro il loro massimo.

### Modificato
- L'unità di misura di un articolo non si può cambiare anche quando l'articolo ha movimenti di
  magazzino.
- Validazione delle quantità e aritmetica esatta sui decimali spostate nel Core, comuni a tutti i moduli.

## [web 0.3.4] – 2026-12-22

### Modificato
- Schermata di avvio ridisegnata: pannello traslucido su sfondo con aloni, griglia e scintille;
  al centro la rete di distribuzione (sede, tre hub alla stessa distanza, due clienti per hub)
  con colli che viaggiano dalla sede agli hub e dagli hub ai clienti, hub che si illuminano
  all'arrivo e spunta di consegna sui clienti. Il nome entra lettera per lettera ed è poi
  attraversato da un'onda; le fasi di avvio scorrono a rotazione.
- La schermata segue il tema chiaro o scuro e il colore principale scelto; la geometria della
  rete si calcola da parametri (distanze, angoli, tempi) invece di coordinate fisse.
- Testi della schermata di avvio non selezionabili; con "riduci movimento" la composizione
  resta ferma, senza colli né scintille.
- La schermata di avvio compare anche durante **login** e **logout**, con fasi proprie e una
  durata minima di 1,2 secondi: se il login fallisce si chiude e il modulo mostra l'errore,
  altrimenti si chiude sulla pagina di destinazione. Il logout è ora un unico componibile
  (`useLogout`) usato dal menu utente e dalla pagina di cambio password.

## [web 0.3.3 · API 0.3.1] – 2026-12-22

### Modificato
- Terminologia dell'interfaccia: "Magazzino" diventa **Hub** e "Customer" diventa **Clienti**;
  tutte le etichette in italiano, salvo gli inglesismi d'uso (ruoli, Hub, Dashboard). Tabelle,
  API e codice restano invariati (`warehouses`, `customers`).
- Testi descrittivi (sottotitoli, introduzioni, conferme, messaggi) riscritti in tono più formale,
  compresa la schermata di avvio ("Gestionale per la distribuzione", "Avvio in corso…").
- API: messaggi di validazione ed errore allineati alla nuova terminologia (hub, cliente);
  hub demo rinominati "Hub Milano/Bergamo/Lecco" con codici `HUB-MI`, `HUB-BG`, `HUB-LC`.

### Corretto
- Menu a tendina dei filtri: stessa altezza, testo e allineamento dei campi di ricerca;
  pannelli delle opzioni con testo e voci più compatti.

## [web 0.3.2] – 2026-12-21

### Modificato
- Titoli in grassetto con dimensioni più distinte; icone in piastrelle colorate e contornate
  (intestazioni di pagina, sezioni, dettagli, righe delle tabelle), con una tonalità per area
  (utenti blu, magazzini arancio, articoli viola, categorie verde acqua, customer verde);
  ombre più morbide e sezioni con il titolo separato da una linea.
- In sviluppo il server di Vite si riavvia quando cambia `package.json`, così la versione
  mostrata nel menu laterale si aggiorna da sola.
- Dettagli: campi con icona, etichetta discreta e valore in evidenza.
- Filtri delle tabelle più compatti; un filtro applicato è evidenziato nel colore principale;
  "Reimposta filtri" e pulsante per aggiornare l'elenco nella barra della tabella. I filtri
  seguono sempre l'URL (anche con avanti/indietro).
- Nuova schermata di avvio (ripristino della sessione): marchio con anello rotante, aloni
  sfumati nel colore principale, barra di avanzamento e versione; statica con "riduci movimento".

## [web 0.3.1] – 2026-12-21

### Modificato
- Nuova grafica "a pannelli": menu laterale e barra superiore in riquadri separati su sfondo
  grigio chiaro, ombre leggere, angoli più contenuti; font Geist (licenza OFL).
- Menu laterale a tutta altezza con logo e pulsante per comprimerlo; percorso (breadcrumb)
  spostato nella barra superiore, con il passaggio chiaro/scuro e l'utente.
- Tabelle: ricerca e filtri dentro il riquadro della tabella, intestazione in grassetto senza
  sfondo, stati come etichette tenui, azioni in un pulsantino quadrato con i tre pallini,
  paginatore con elementi per pagina e riepilogo a sinistra e pagine a destra.
- Dashboard con saluto personale secondo l'ora del giorno.

## [0.3.0] – 2026-12-21

Passo 3: anagrafiche (utenti, magazzini, catalogo, customer). API e web alla 0.3.0.

### Aggiunto
- Catalogo (API, solo admin): categorie, unità di misura con i decimali ammessi, articoli con
  codice a barre EAN-13 verificato, assegnazione degli articoli agli agent con la giacenza
  massima (`/api/v1/categories`, `/units`, `/articles`, `/article-assignments`); l'agent legge
  i propri articoli da `/api/v1/me/articles`. Dati demo: catalogo generico di 40 articoli.
- Customer (API): creati dall'agent, che ne diventa l'agent associato; partita IVA italiana
  verificata e univoca (il duplicato non rivela il customer esistente); l'agent vede e modifica
  solo i propri, l'admin tutti e gestisce disattivazione e agent associati (`/api/v1/customers`).
  Dati demo: 30 customer, alcuni condivisi tra due agent.
- Customer (interfaccia): elenco con ricerca e filtri (per l'admin anche per agent, con i customer
  senza agent evidenziati), creazione da parte dell'agent, dettaglio con dati generali modificabili
  e, per l'admin, scheda "Agent associati" con associazione e rimozione.
- Catalogo (interfaccia): pagina Articoli con dettaglio a schede (dati generali e assegnazioni
  agli agent), Categorie e Unità di misura gestite in finestra, scheda "Articoli assegnati" nel
  dettaglio di un agent, pagina "I miei articoli" per l'agent; menu "Catalogo".
- Gestione utenti (`/api/v1/users`, pagina "Utenti"): su gestisce gli admin, admin gestisce
  agent e operator. Ricerca, filtri, ordinamenti, creazione e modifica, attivazione e
  disattivazione (chiude le sessioni), password temporanea mostrata una sola volta.
- Gestione magazzini (`/api/v1/warehouses`, pagina "Magazzini", solo admin); un magazzino
  con utenti attivi non si disattiva.
- Cambio password (`POST /api/v1/auth/password`), obbligatorio al primo accesso con una
  password temporanea: fino ad allora le altre API rispondono 403.
- Elenchi paginati lato server riutilizzabili (stato nell'URL) e campi di modulo con gli
  errori di validazione del back-end; testi interni di PrimeVue in italiano.

- Pagine di dettaglio di utenti e magazzini (intestazione con azioni, schede, campi in
  sola lettura), con la modifica nella pagina stessa; pagine dedicate per la creazione.

### Modificato
- Dati demo solo di fantasia (la demo è pubblica): customer con ragioni sociali inventate,
  email sul dominio riservato `.test` e partite IVA con codice d'ufficio mai assegnato;
  articoli senza marchi registrati e con codici a barre a prefisso 200 (uso interno GS1);
  indirizzi dei magazzini generici.
- Tabelle: righe evidenziate al passaggio del mouse e cliccabili per aprire il dettaglio,
  intestazioni più marcate, ruoli con icona e colore, stato con indicatore colorato,
  azioni di riga raccolte nel menu a tre pallini.
- Percorso (breadcrumb) su più livelli ("Utenti › Mario Rossi").
- Utenti divisi in account (`users`, con `roles`) e anagrafica (`user_profiles`).
- La barra superiore mostra nome e cognome, ruolo ed email.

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

# MyERP – Requisiti funzionali

- **Stato:** Approvato
- **Data:** 2026-12-16

MyERP gestisce lo stock di una sede centrale e di magazzini (hub) condivisi da più agent,
con due flussi di ordine: il **rifornimento** (agent → sede) e il **prelievo** (agent → magazzino → customer).

## Autenticazione
- Login con email e password; access token di breve durata (default 5 minuti) con refresh automatico
  e refresh token di durata maggiore (default 12 ore). Dettagli in ADR 0004.
- Tentativi di login limitati (default 5).
- Il link "Password dimenticata" è presente nella pagina di login ma **non attivo** nella versione base.
- Tutti i valori sono parametri configurabili (ADR 0012); gli endpoint e la sezione "Impostazioni"
  per il `su` sono rimandati a un passo successivo.

## Ruoli

| Ruolo | Descrizione |
| --- | --- |
| `su` (super admin) | Unico utente che configura le impostazioni di sistema (settings). |
| `admin` | Sede centrale: anagrafiche, stock centrale, assegnazioni, gestione ordini di rifornimento. |
| `agent` | Possiede una quota di stock in un magazzino; ordina alla sede e invia prelievi verso i customer. |
| `operator` | Assegnato a un magazzino; riceve la merce dalla sede e lavora gli ordini di prelievo. |

## Permessi

| Funzione | su | admin | agent | operator |
| --- | --- | --- | --- | --- |
| Impostazioni di sistema | ✓ | – | – | – |
| Utenti | gestisce gli admin | gestisce agent e operator | – | – |
| Magazzini, articoli, categorie, unità di misura | – | ✓ | – | – |
| Rettifica inventariale della sede | – | ✓ | – | – |
| Assegnazione articoli e quantità massima agli agent | – | ✓ | – | – |
| Customer | – | vede tutti | crea / vede i propri | – |
| Giacenza | – | tutte | solo la propria | del proprio magazzino, suddivisa per agent |
| Ordine di rifornimento | – | accetta / rifiuta / spedisce | crea, invia | conferma il ricevimento |
| Ordine di prelievo | – | vede tutti | crea, invia | lavora |

## Utenti e anagrafiche

- Account (accesso: email, password, ruolo, stato) separato dall'anagrafica della persona
  (nome, cognome, magazzino).
- Il `su` gestisce gli `admin`; l'`admin` gestisce `agent` e `operator`. Nessuno crea un `su`.
- Alla creazione il sistema genera una **password temporanea**, mostrata una sola volta a chi
  crea l'utente; al primo accesso l'utente deve sceglierne una nuova. L'email di benvenuto
  (senza password) nella demo non viene inviata realmente.
- Utenti, magazzini e articoli **non si eliminano: si disattivano**. L'eliminazione da parte del
  `su` è prevista ma non sviluppata nella demo.
- Un magazzino con utenti attivi assegnati non può essere disattivato.

## Regole di dominio

### Agent e magazzini
- Un agent appartiene a **un solo magazzino** (modello predisposto per estenderlo in futuro).
- Più agent possono condividere lo stesso magazzino; lo stock nel magazzino è **suddiviso per agent**.
- Un agent vede **solo la propria** giacenza.
- Un operator è assegnato a **un solo magazzino**.

### Articoli
- Ogni articolo ha codice univoco, nome, descrizione, categoria (un solo livello), unità di misura
  e codice a barre EAN-13 facoltativo (verificato con la cifra di controllo). Niente prezzi.
- L'unità di misura stabilisce i decimali ammessi nelle quantità (0 per i pezzi, 3 per i chilogrammi);
  i decimali di un'unità già usata non si possono cambiare, e nemmeno l'unità di un articolo già assegnato.
- Categorie e unità disattivate restano sugli articoli che le usano ma non sono proponibili per i nuovi.

### Articoli assegnati
- L'admin assegna a ogni agent gli articoli ordinabili e, per ciascuno, la **giacenza massima**
  (un agent alla volta: l'assegnazione multipla non è prevista nella demo).
- Si assegnano solo articoli attivi ad agent attivi; l'agent vede i propri articoli con il massimo.
- Limite: `giacenza + in transito + ordini inviati/accettati + quantità richiesta ≤ massimo assegnato`.
  Il controllo avviene all'invio dell'ordine e di nuovo all'accettazione.
- Un articolo rimosso dall'assegnazione non è più ordinabile, ma la giacenza residua resta prelevabile.

### Customer
- Creati dall'agent (solo da lui), che ne diventa automaticamente associato. Relazione molti-a-molti con gli agent.
- Dati: ragione sociale, P.IVA, indirizzo di spedizione (via, CAP, città, provincia); email, telefono
  e note facoltativi. Un solo indirizzo di spedizione e niente codice fiscale nella demo.
- La P.IVA è **unica** e verificata con la cifra di controllo: un inserimento con P.IVA già presente
  è rifiutato con errore di duplicato, senza rivelare il customer esistente.
- L'agent vede e modifica solo i propri customer; l'admin li vede tutti.
- L'associazione di ulteriori agent e la rimozione sono gestite dall'admin; un customer può restare
  senza agent, in attesa che l'admin lo riassegni. Solo l'admin disattiva un customer.

## Ordini

### Rifornimento (agent → sede centrale)

```
bozza → inviato → accettato → spedito (in transito) → ricevuto
                 ↘ rifiutato
```

- Ogni agent può avere **una sola bozza**; la bozza può essere eliminata.
- Dopo l'invio l'agent non può più intervenire sull'ordine.
- L'admin accetta o rifiuta l'ordine intero (nessuna approvazione parziale) e lo spedisce.
- L'operator del magazzino conferma il **ricevimento**: solo allora la merce entra nella giacenza
  dell'agent. Nella demo il ricevimento è sempre completo (niente merce mancante o danneggiata).
- L'admin vede tutti gli ordini con il relativo stato, filtrabili per agent; le bozze restano
  visibili solo all'agent.
- Il numero dell'ordine (`RIF-2026-00001`) si assegna all'invio, con un progressivo per anno.
- Il motivo del rifiuto è facoltativo.
- All'invio e all'accettazione ogni riga deve rispettare il doppio limite; l'accettazione
  impegna la merce in sede, la spedizione la fa uscire (merce in transito).

### Prelievo (agent → magazzino → customer)

```
bozza → inviato → in preparazione → preparato → spedito al customer
                 ↘ rifiutato
```

- Ogni agent può avere **una sola bozza**.
- L'agent indica il **customer** di destinazione.
- Dopo l'invio l'ordine passa all'operator del magazzino, che lo lavora; può rifiutarlo solo finché è in stato "inviato".
- L'agent sceglie solo tra i propri clienti attivi; l'indirizzo di spedizione viene copiato
  nell'ordine e aggiornato all'invio. Dopo l'invio l'agent non può annullare l'ordine.
- Si possono prelevare anche articoli non più assegnati all'agent, purché ne abbia disponibile;
  ogni riga non può superare il disponibile dell'agent nel suo hub.
- Numero `PRE-2026-00001`, assegnato all'invio; motivo del rifiuto facoltativo.
- Nella demo la spedizione è sempre completa (in produzione andrebbero gestite le spedizioni
  parziali). L'admin consulta gli ordini di prelievo senza intervenire.

## Modello dello stock

Per ogni combinazione **sede o magazzino + agent + articolo**: giacenza e impegnato
(`disponibile = giacenza − impegnato`). Ogni variazione genera un **movimento** di magazzino.

Il rifornimento della sede dai fornitori non è gestito: la giacenza iniziale arriva dai dati
di esempio e l'admin la corregge con le **rettifiche inventariali**, solo sulla sede. Indica la
quantità contata e il sistema registra la differenza come movimento. Causali: inventario
fisico, merce danneggiata, smarrimento, errore di registrazione, altro (con nota obbligatoria).
La quantità contata non può essere inferiore all'impegnato.

Doppio limite sugli ordini: un rifornimento non può superare né il massimo dell'agent né il
**disponibile della sede** (massimo 120, richiesta 100, disponibile in sede 80 → rifiutato);
un prelievo non può superare il disponibile dell'agent nel suo hub.

| Evento | Effetto |
| --- | --- |
| Rettifica inventariale (admin) | sede: giacenza ± (differenza con la quantità contata) |
| Rifornimento accettato | sede: impegnato + |
| Rifornimento spedito | sede: giacenza − e impegnato −; merce in transito |
| Rifornimento ricevuto | magazzino/agent: giacenza + |
| Prelievo inviato | magazzino/agent: impegnato + |
| Prelievo spedito al customer | magazzino/agent: giacenza − e impegnato − |
| Prelievo rifiutato | magazzino/agent: impegnato − |

## Notifiche e processi automatici

**Nella demo** (web 0.7.0) le notifiche sono dimostrative: il front-end le ricava dallo stato
attuale degli ordini visibili all'utente, con i destinatari indicati sotto; email e processi
automatici non sono attivi. Quanto segue descrive la soluzione prevista in produzione.

Destinatari: rifornimento inviato → admin; accettato o rifiutato → agent; spedito → agent e
operator dell'hub; ricevuto → agent e admin. Prelievo inviato → operator dell'hub; avviato,
preparato, spedito o rifiutato → agent.

- Notifica (in-app ed email di test con Mailpit) a ogni cambio di stato di un ordine.
- Job schedulato giornaliero: segnala all'admin le spedizioni non ricevute dopo X giorni
  (default 3, parametro configurabile dal `su`).

## Fuori perimetro nella versione base
- Approvazione parziale degli ordini.
- Più magazzini per agent.
- Gestione fornitori (il carico centrale è manuale).
- Recupero password (link presente ma non attivo).

## Dati demo

La demo è pubblica: i dati di esempio non devono poter corrispondere a persone, aziende,
domini, partite IVA o prodotti reali. Ragioni sociali inventate (con "Demo" nel nome), email
sul dominio riservato `.test`, partite IVA con codice d'ufficio `000` (mai assegnato), articoli
con nomi generici senza marchi e codici a barre con prefisso 200 (riservato da GS1 all'uso
interno), indirizzi generici.

## Terminologia dell'interfaccia

Nell'interfaccia i magazzini periferici si chiamano **hub** e i customer **clienti**; nel codice,
nelle tabelle e nelle API restano `warehouses` e `customers`. Le etichette sono in italiano, salvo
gli inglesismi d'uso (nomi dei ruoli, Hub, Dashboard).

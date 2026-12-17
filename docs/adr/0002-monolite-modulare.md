# 0002 – Monolite modulare e confini tra moduli

- **Stato:** Accettato
- **Data:** 2026-12-16

## Contesto
Il dominio comprende aree distinte (catalogo, stock, ordini, customer, notifiche) che devono
evolvere in modo indipendente. Un'architettura a microservizi fin dall'inizio porterebbe costi
operativi (rete, deploy, consistenza distribuita) sproporzionati rispetto alle dimensioni del progetto.

## Decisione
Un'unica applicazione Laravel suddivisa in moduli con confini espliciti:

| Modulo | Responsabilità |
| --- | --- |
| Identity | Utenti, ruoli, autenticazione, impostazioni |
| Catalog | Articoli, assegnazioni agli agent con giacenza massima |
| Customers | Customer e relazione con gli agent |
| Inventory | Sede e magazzini, giacenze, impegni, movimenti |
| Replenishment | Ordini di rifornimento |
| Fulfillment | Ordini di prelievo |
| Notifications | Notifiche in-app ed email |

Struttura: `api/app/Modules/<Modulo>/` con `Models`, `Actions`, `Http`, `Events`, `Listeners`,
`Policies` e un `ServiceProvider` per modulo. Il front-end rispecchia la stessa divisione in
`web/src/modules/<modulo>/`.

Regole:
- Un modulo non modifica direttamente i modelli di un altro: usa i servizi pubblici
  (interfacce registrate nel container) oppure reagisce agli eventi.
- Le letture tra moduli passano dai servizi pubblici, non da query dirette su tabelle altrui.

## Alternative considerate
- **Monolite tradizionale (struttura Laravel di default):** più semplice, ma i confini restano impliciti.
- **Microservizi:** isolamento massimo, ma complessità non giustificata in questa fase.

## Conseguenze
- Confini chiari, testabili e documentabili.
- Il modulo Notifications è candidato a essere estratto come microservizio in futuro.
- Richiede disciplina: le dipendenze tra moduli vanno verificate in code review (eventualmente con test architetturali Pest).

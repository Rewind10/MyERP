# 0008 – Eventi di dominio, code e outbox

- **Stato:** Accettato (integrato da 0013)
- **Data:** 2026-12-16

## Contesto
I cambi di stato degli ordini devono produrre effetti collaterali (notifiche, aggiornamenti in
altri moduli) senza accoppiare i moduli e senza perdere eventi in caso di errore.

## Decisione
- Ogni transizione emette un **evento di dominio** (es. `ReplenishmentOrderShipped`).
- Gli eventi sono inviati **dopo il commit** della transazione (`ShouldDispatchAfterCommit`),
  così un rollback non genera notifiche per modifiche mai avvenute.
- I listener con effetti esterni (email, notifiche) sono **in coda** (Redis + Laravel Horizon),
  con retry, backoff esponenziale e gestione dei job falliti.
- I listener sono **idempotenti**: un evento rielaborato non produce effetti doppi.
- Le API di creazione critiche accettano un header `Idempotency-Key`.
- **Outbox transazionale**: introdotto quando il modulo Notifications verrà estratto come
  servizio esterno; fino ad allora il dispatch dopo il commit è sufficiente.
- Job schedulato giornaliero per le spedizioni non ricevute (soglia configurabile, ADR 0012).

## Alternative considerate
- **Chiamate dirette tra moduli:** semplici ma con accoppiamento forte.
- **Message broker esterno (RabbitMQ, Kafka):** sproporzionato per un monolite.

## Conseguenze
- Moduli disaccoppiati, effetti collaterali asincroni e osservabili da Horizon.
- Redis diventa un componente necessario dell'ambiente.

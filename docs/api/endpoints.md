# Catalogo degli endpoint

Documento vivo: ogni endpoint viene aggiunto quando è sviluppato.
Regole comuni (prefisso `/api/v1`, formato risposte ed errori): [ADR 0015](../adr/0015-convenzioni-api.md).

## Autenticazione (modulo Identity)

| Metodo | Percorso | Ruoli | Descrizione | Stato |
| --- | --- | --- | --- | --- |
| POST | `/auth/login` | pubblico | Login: restituisce l'access token e imposta il cookie del refresh token | Implementato |
| POST | `/auth/refresh` | pubblico (cookie) | Ruota il refresh token e restituisce un nuovo access token | Implementato |
| GET | `/auth/demo-accounts` | pubblico | Account demo per "Accedi come…": `{ enabled, accounts: [{ role, name }] }`, vuoto senza modalità demo | Implementato |
| POST | `/auth/demo-login` | pubblico, limitato per IP | Accesso senza password con l'account demo del ruolo (`role`: admin, agent, operator); stessa risposta del login. 404 `demo_unavailable` senza modalità demo | Implementato |
| POST | `/auth/logout` | autenticato | Revoca l'access token e la famiglia di refresh token; elimina il cookie | Implementato |
| GET | `/auth/me` | autenticato | Utente corrente con ruolo, profilo e magazzino | Implementato |
| POST | `/auth/password` | autenticato | Cambio della propria password (`current_password`, `password`, `password_confirmation`) | Implementato |

### Dettaglio

**`POST /auth/login`** – corpo: `{ "email": "…", "password": "…" }`

Risposta 200 (il refresh token è solo nel cookie `myerp_refresh`, `HttpOnly`, `SameSite=Strict`, `Path=/api/v1/auth`):
```json
{
  "data": {
    "access_token": "1|…",
    "token_type": "Bearer",
    "expires_in": 300,
    "user": { "id": 1, "name": "…", "email": "…", "role": "admin" }
  }
}
```

| Errore | HTTP | `code` |
| --- | --- | --- |
| Campi mancanti o non validi | 422 | `validation_failed` |
| Email o password errate | 401 | `invalid_credentials` |
| Utente disattivato | 403 | `account_disabled` |
| Troppi tentativi (`details.retry_after_seconds`) | 429 | `login_locked` |

**`POST /auth/refresh`** – nessun corpo, usa il cookie. Risposta 200 come il login, con un nuovo cookie.
Errore 401 `invalid_refresh_token` (cookie assente, scaduto o revocato; il riuso di un token già ruotato revoca l'intera sessione). In caso di errore il cookie viene eliminato.

**`POST /auth/logout`** – header `Authorization: Bearer …`. Risposta 204, cookie eliminato.

**`GET /auth/me`** – header `Authorization: Bearer …`. Risposta 200 `{ "data": { "id", "name", "email", "role" } }`.

Con una password temporanea (`must_change_password: true`) tutte le API diverse da
`/auth/me`, `/auth/password`, `/auth/refresh` e `/auth/logout` rispondono 403 `password_change_required`.

**Modalità demo** (`DEMO_MODE=true`, config `myerp.demo`): gli account demo sono gli utenti
principali dei ruoli in `DEMO_ROLES` (mai il super admin). Non si possono modificare: cambio
password, nuova password temporanea, attivazione/disattivazione e modifica rispondono
403 `demo_account_locked`. `POST /auth/demo-login` accetta `DEMO_THROTTLE_PER_MINUTE` accessi
al minuto per IP (poi 429 `too_many_requests`).

## Utenti (modulo Identity)

Permessi (UserPolicy): `su` gestisce gli `admin`; `admin` gestisce `agent` e `operator`.
Nessuno gestisce un `su` né sé stesso. Gli utenti non si eliminano: si disattivano.

| Metodo | Percorso | Descrizione | Stato |
| --- | --- | --- | --- |
| GET | `/users` | Elenco paginato. Filtri: `search`, `role`, `is_active`, `warehouse_id`. Ordinamenti: `name`, `email`, `created_at` | Implementato |
| POST | `/users` | Creazione con password temporanea, restituita una sola volta in `meta.temporary_password` (201) | Implementato |
| GET | `/users/{id}` | Dettaglio | Implementato |
| PUT | `/users/{id}` | Modifica di account e profilo | Implementato |
| POST | `/users/{id}/activate` | Attivazione | Implementato |
| POST | `/users/{id}/deactivate` | Disattivazione e chiusura di tutte le sessioni | Implementato |
| POST | `/users/{id}/reset-password` | Nuova password temporanea in `meta.temporary_password` | Implementato |

Corpo di creazione/modifica: `first_name`, `last_name`, `email`, `role`, `warehouse_id`
(obbligatorio per `agent` e `operator`, vietato per gli altri ruoli; magazzino attivo).

## Magazzini (modulo Inventory)

Permesso `manage-warehouses` (solo `admin`). I magazzini non si eliminano: si disattivano.

| Metodo | Percorso | Descrizione | Stato |
| --- | --- | --- | --- |
| GET | `/warehouses` | Elenco paginato. Filtri: `search`, `is_active`, `city`. Ordinamenti: `code`, `name`, `city` | Implementato |
| POST | `/warehouses` | Creazione (`code`, `name`, `address`, `city`, `province`) (201) | Implementato |
| GET | `/warehouses/{id}` | Dettaglio | Implementato |
| PUT | `/warehouses/{id}` | Modifica | Implementato |
| POST | `/warehouses/{id}/activate` | Attivazione | Implementato |
| POST | `/warehouses/{id}/deactivate` | Disattivazione; 409 `warehouse_in_use` se ha utenti attivi | Implementato |

Esempio di elenco: `GET /warehouses?filter[is_active]=1&sort=-name&page=2&per_page=25`
→ `{ "data": [...], "links": {...}, "meta": { "current_page", "per_page", "total", "last_page", ... } }`.
`per_page` è limitato a 100 (`config/myerp.php`).

## Catalogo (modulo Catalog)

Permesso `manage-catalog` (solo `admin`), salvo `/me/articles` (permesso `view-own-articles`, solo `agent`).
Categorie, unità di misura e articoli non si eliminano: si disattivano.

| Metodo | Percorso | Descrizione | Stato |
| --- | --- | --- | --- |
| GET | `/categories` | Elenco con numero di articoli. Filtri: `search`, `is_active`. Ordinamenti: `name`, `articles_count` | Implementato |
| POST | `/categories` | Creazione (`name` univoco, `description`) (201) | Implementato |
| PUT | `/categories/{id}` | Modifica | Implementato |
| POST | `/categories/{id}/activate`, `/deactivate` | Attivazione e disattivazione | Implementato |
| GET | `/units` | Elenco con numero di articoli. Filtri: `search`, `is_active`. Ordinamenti: `code`, `name` | Implementato |
| POST | `/units` | Creazione (`code` univoco, `name`, `decimals` da 0 a 3) (201) | Implementato |
| PUT | `/units/{id}` | Modifica; `decimals` non modificabile se l'unità è usata da un articolo (422) | Implementato |
| POST | `/units/{id}/activate`, `/deactivate` | Attivazione e disattivazione | Implementato |
| GET | `/articles` | Elenco con numero di agent assegnati e giacenza della sede (`headquarters_stock`). Filtri: `search` (codice, nome, EAN), `category_id`, `unit_id`, `is_active`. Ordinamenti: `sku`, `name`, `assignments_count`, `created_at` | Implementato |
| POST | `/articles` | Creazione (`sku`, `name`, `description`, `category_id`, `unit_id`, `barcode` EAN-13 facoltativo) (201) | Implementato |
| GET | `/articles/{id}` | Dettaglio, con la giacenza della sede | Implementato |
| PUT | `/articles/{id}` | Modifica; `unit_id` non modificabile se l'articolo è assegnato o ha movimenti di magazzino (422) | Implementato |
| POST | `/articles/{id}/activate`, `/deactivate` | Attivazione e disattivazione | Implementato |
| GET | `/article-assignments` | Assegnazioni con articolo, agent, magazzino, giacenza dell'agent (`stock`) e merce in arrivo (`incoming`). Filtri: `article_id`, `agent_id`, `search`, `out_of_stock`. Ordinamenti: `article`, `max_stock`, `available`, `updated_at` | Implementato |
| POST | `/article-assignments` | Assegnazione (`article_id` attivo, `agent_id` agent attivo, `max_stock`) (201) | Implementato |
| PUT | `/article-assignments/{id}` | Modifica di `max_stock` | Implementato |
| DELETE | `/article-assignments/{id}` | Rimozione (204) | Implementato |
| GET | `/me/articles` | Articoli assegnati all'agent autenticato (stessi filtri e ordinamenti) | Implementato |

`max_stock` è maggiore di zero, con al più i decimali dell'unità di misura dell'articolo; nelle
risposte è una stringa con tre decimali (`"50.000"`) per non perdere precisione.

## Giacenze e movimenti (modulo Inventory)

Permesso `view-stock` (admin, agent, operator) per la consultazione, `manage-stock` (solo `admin`)
per le rettifiche. Visibilità: l'admin vede tutto, l'agent solo le proprie giacenze negli hub,
l'operator quelle del proprio hub suddivise per agent; i filtri non allargano la visibilità.

| Metodo | Percorso | Ruoli | Descrizione | Stato |
| --- | --- | --- | --- | --- |
| GET | `/stock-levels` | admin, agent, operator | Giacenze con articolo, hub e agent. Filtri: `location` (`headquarters`, `hubs`), `warehouse_id`, `agent_id`, `article_id`, `search` (articolo), `out_of_stock`. Ordinamenti: `article`, `on_hand`, `reserved`, `available`, `updated_at` | Implementato |
| GET | `/stock-movements` | admin, agent, operator | Registro dei movimenti. Filtri: quelli delle giacenze più `type`, `reason`, `date_from`, `date_to` (AAAA-MM-GG). Ordinamento: `created_at` (predefinito dal più recente) | Implementato |
| POST | `/stock-adjustments` | admin | Rettifica inventariale della sede (201 con il movimento) | Implementato |

Corpo della rettifica: `article_id`, `counted_quantity` (quantità contata, zero o più, nei decimali
dell'unità), `reason` (`physical_count`, `damaged`, `lost`, `recording_error`, `other`), `note`
(obbligatoria con `other`). La differenza con la giacenza diventa il movimento; 409
`adjustment_without_change` se la quantità coincide con la giacenza, 409 `stock_below_reserved`
se è inferiore all'impegnato.

Le quantità (`on_hand`, `reserved`, `available`, variazioni) sono stringhe con tre decimali.
Tipi di movimento: `initial_load` (dati di esempio), `adjustment`, `replenishment_reserved`,
`replenishment_shipped`, `replenishment_received`, `picking_reserved`, `picking_released`,
`picking_shipped` (con il riferimento all'ordine).

## Ordini di rifornimento (modulo Replenishment)

Permessi: `view-replenishment` (admin, agent, operator), `create-replenishment` (agent),
`manage-replenishment` (admin), `receive-replenishment` (operator). Visibilità: l'agent vede i
propri ordini (bozza compresa), l'admin tutti tranne le bozze, l'operator quelli destinati al
proprio hub dalla spedizione in poi; un ordine non visibile risponde 404.

| Metodo | Percorso | Ruoli | Descrizione | Stato |
| --- | --- | --- | --- | --- |
| GET | `/replenishment-orders` | admin, agent, operator | Elenco con numero di righe. Filtri: `status` (anche più valori separati da virgola), `agent_id`, `warehouse_id`, `search` (numero), `date_from`, `date_to` (data di invio). Ordinamenti: `number`, `submitted_at`, `updated_at` | Implementato |
| GET | `/replenishment-orders/{id}` | admin, agent, operator | Dettaglio con righe, limiti delle righe (bozza e inviato) e storico | Implementato |
| POST | `/replenishment-orders` | agent | Nuova bozza (`notes` facoltative) (201); 409 `draft_already_exists` | Implementato |
| PUT | `/replenishment-orders/{id}` | agent | Note della bozza | Implementato |
| DELETE | `/replenishment-orders/{id}` | agent | Eliminazione della bozza (204) | Implementato |
| POST | `/replenishment-orders/{id}/lines` | agent | Nuova riga (`article_id` assegnato e attivo, `quantity`) | Implementato |
| PUT, DELETE | `/replenishment-orders/{id}/lines/{lineId}` | agent | Modifica della quantità, rimozione | Implementato |
| POST | `/replenishment-orders/{id}/submit` | agent | Invio: numero `RIF-<anno>-<progressivo>`, controllo del doppio limite | Implementato |
| POST | `/replenishment-orders/{id}/accept` | admin | Accettazione: ricontrollo dei limiti e impegno della merce in sede | Implementato |
| POST | `/replenishment-orders/{id}/reject` | admin | Rifiuto, con `reason` facoltativo | Implementato |
| POST | `/replenishment-orders/{id}/ship` | admin | Spedizione: la merce esce dalla sede ed è in transito | Implementato |
| POST | `/replenishment-orders/{id}/receive` | operator | Ricevimento completo: la merce entra nella giacenza dell'agent | Implementato |

Ogni ordine riporta `actions`, le azioni consentite all'utente nello stato attuale (`edit`,
`delete`, `submit`, `accept`, `reject`, `ship`, `receive`). Il limite di una riga (`limit`)
indica `max_stock`, `on_hand`, `incoming` (ordini inviati, accettati e spediti),
`headquarters_available` e `max_orderable`. Errori: 409 `invalid_transition`,
`order_not_editable`, `order_empty`, `agent_without_warehouse`, `insufficient_stock`,
`replenishment_limit_exceeded` (con le righe da correggere in `details.lines`).

## Ordini di prelievo (modulo Fulfillment)

Permessi: `view-picking` (admin, agent, operator), `create-picking` (agent), `process-picking`
(operator). Visibilità: l'agent vede i propri ordini (bozza compresa), l'operator quelli del
proprio hub tranne le bozze, l'admin tutti tranne le bozze, in sola lettura; un ordine non
visibile risponde 404. Filtri, ordinamenti e forma della risposta come per i rifornimenti.

| Metodo | Percorso | Ruoli | Descrizione | Stato |
| --- | --- | --- | --- | --- |
| GET | `/picking-orders` | admin, agent, operator | Elenco. Filtri comuni agli ordini più `customer_id` | Implementato |
| GET | `/picking-orders/{id}` | admin, agent, operator | Dettaglio con righe (nella bozza con il disponibile dell'agent) e storico | Implementato |
| POST | `/picking-orders` | agent | Nuova bozza (`customer_id` attivo e associato all'agent, `notes`) (201); 409 `draft_already_exists` | Implementato |
| PUT | `/picking-orders/{id}` | agent | Cliente e note della bozza | Implementato |
| DELETE | `/picking-orders/{id}` | agent | Eliminazione della bozza (204) | Implementato |
| POST | `/picking-orders/{id}/lines` | agent | Nuova riga (`article_id` con disponibile nella giacenza dell'agent, `quantity`) | Implementato |
| PUT, DELETE | `/picking-orders/{id}/lines/{lineId}` | agent | Modifica della quantità, rimozione | Implementato |
| POST | `/picking-orders/{id}/submit` | agent | Invio: numero `PRE-<anno>-<progressivo>`, indirizzo copiato dal cliente, merce impegnata | Implementato |
| POST | `/picking-orders/{id}/start` | operator | Avvio della preparazione | Implementato |
| POST | `/picking-orders/{id}/prepare` | operator | Ordine preparato | Implementato |
| POST | `/picking-orders/{id}/ship` | operator | Spedizione completa al cliente: la merce esce dall'hub | Implementato |
| POST | `/picking-orders/{id}/reject` | operator | Rifiuto (solo se inviato), con `reason` facoltativo: la merce torna disponibile | Implementato |

Ogni ordine riporta il cliente con l'indirizzo di spedizione (`customer`) e le azioni consentite
(`edit`, `delete`, `submit`, `start`, `prepare`, `ship`, `reject`). Errori: 409
`picking_limit_exceeded` (righe in `details.lines` con `requested` e `available`),
`customer_not_available`, più quelli comuni agli ordini.

## Customer (modulo Customers)

Permessi: `view-customers` (admin e agent), `create-customers` (agent), `manage-customers` (admin).
L'admin vede tutti i customer, l'agent solo quelli a cui è associato: un customer non visibile
risponde 404. I customer non si eliminano: si disattivano (solo admin).

| Metodo | Percorso | Ruoli | Descrizione | Stato |
| --- | --- | --- | --- | --- |
| GET | `/customers` | admin, agent | Elenco con numero di agent associati. Filtri: `search` (ragione sociale, P.IVA, città), `is_active`, `agent_id`. Ordinamenti: `business_name`, `city`, `agents_count`, `created_at` | Implementato |
| POST | `/customers` | agent | Creazione; l'agent ne diventa l'agent associato (201) | Implementato |
| GET | `/customers/{id}` | admin, agent | Dettaglio; per l'admin con gli agent associati (`agents`, con il magazzino) | Implementato |
| PUT | `/customers/{id}` | admin, agent associato | Modifica | Implementato |
| POST | `/customers/{id}/activate`, `/deactivate` | admin | Attivazione e disattivazione | Implementato |
| POST | `/customers/{id}/agents` | admin | Associa un agent attivo (`agent_id`) | Implementato |
| DELETE | `/customers/{id}/agents/{agentId}` | admin | Rimuove un'associazione; il customer può restare senza agent (204) | Implementato |

Corpo di creazione/modifica: `business_name`, `vat_number` (partita IVA italiana con cifra di
controllo; spazi e prefisso `IT` vengono tolti), `address`, `postal_code` (5 cifre), `city`,
`province` (2 lettere), `email`, `phone`, `notes` (facoltativi). Una partita IVA già presente
è rifiutata (422) con un messaggio che non rivela il customer esistente.

## Impostazioni (Core)

| Metodo | Percorso | Ruoli | Descrizione | Stato |
| --- | --- | --- | --- | --- |
| GET | `/settings` | su | Elenco delle impostazioni con valore, default, limiti e ultima modifica | Implementato |
| PUT | `/settings/{key}` | su | Modifica di un'impostazione (effetto immediato) | Implementato |
| DELETE | `/settings/{key}` | su | Ripristino del valore predefinito | Implementato |

### Dettaglio

Permesso `manage-settings` (solo `su`): gli altri ruoli ricevono 403 `forbidden`.

**`GET /settings`** – risposta 200:
```json
{
  "data": [
    {
      "key": "auth.access_token_ttl_minutes",
      "group": "auth",
      "type": "int",
      "value": 10,
      "default": 5,
      "min": 1,
      "max": 60,
      "customized": true,
      "updated_at": "2026-12-18T10:30:00+00:00",
      "updated_by": { "id": 1, "name": "Su" }
    }
  ]
}
```

**`PUT /settings/{key}`** – corpo `{ "value": 10 }`. Risposta 200 con l'impostazione aggiornata.
Errori: 404 `not_found` (chiave inesistente), 422 `validation_failed` (tipo o intervallo non validi, dettagli in `details.value`).

**`DELETE /settings/{key}`** – risposta 200 con l'impostazione al valore predefinito (`customized: false`).

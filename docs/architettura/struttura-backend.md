# Struttura del back-end (`api/`)

Documento vivo: si aggiorna a ogni modulo sviluppato.
Decisioni di riferimento: ADR 0002 (moduli), 0009 (convenzioni), 0015 (API).

## Albero

```
api/
├─ app/
│  ├─ Core/                         Infrastruttura trasversale (non è un modulo di dominio)
│  │  ├─ Settings/                  Impostazioni di sistema (ADR 0012)
│  │  │  ├─ Contracts/Settings.php     Contratto usato dai moduli
│  │  │  ├─ DatabaseSettings.php       Implementazione: database + cache, validazione tipo/intervallo
│  │  │  ├─ Models/Setting.php
│  │  │  ├─ Data/SettingData.php       Descrizione completa di un'impostazione
│  │  │  ├─ Http/                      Controller, Form Request, Resource e rotte /settings
│  │  │  └─ Exceptions/
│  │  ├─ Http/ApiExceptionRenderer.php  Formato uniforme degli errori (ADR 0015)
│  │  ├─ Exceptions/DomainException.php Base delle eccezioni di dominio (codice stabile, 409)
│  │  ├─ Database/Migrations/        Tabella settings
│  │  └─ Providers/
│  │     ├─ CoreServiceProvider.php     Binding di Settings, migrazioni del Core
│  │     └─ ModuleServiceProvider.php   Provider base dei moduli: carica rotte (/api/v1) e migrazioni
│  └─ Modules/
│     └─ <Modulo>/                  Identity, Catalog, Customers, Inventory, Replenishment, Fulfillment, Notifications
│        ├─ Actions/                Un caso d'uso per classe (es. LoginUser, SubmitReplenishmentOrder)
│        ├─ Contracts/              Interfacce pubbliche usate dagli altri moduli
│        ├─ Services/               Implementazioni dei contratti e logica riusabile
│        ├─ Data/                   DTO tipizzati in ingresso/uscita dalle Actions
│        ├─ Enums/                  Ruoli, stati degli ordini, tipi di movimento
│        ├─ Events/                 Eventi di dominio
│        ├─ Listeners/              Reazioni agli eventi (in coda quando hanno effetti esterni)
│        ├─ Models/                 Modelli Eloquent del modulo
│        ├─ Policies/               Autorizzazione sui record
│        ├─ Http/
│        │  ├─ Controllers/         Controller sottili: validano, chiamano l'Action, restituiscono la Resource
│        │  ├─ Requests/            Form Request di validazione
│        │  └─ Resources/           API Resources (formato di risposta)
│        ├─ Database/
│        │  ├─ Migrations/
│        │  ├─ Factories/
│        │  └─ Seeders/
│        ├─ routes.php              Rotte del modulo, montate sotto /api/v1
│        └─ <Modulo>ServiceProvider.php   Estende ModuleServiceProvider; registra binding, policies, eventi
├─ config/
│  └─ myerp.php                     Definizione delle impostazioni: default, tipo, intervallo
├─ lang/it/                         Traduzioni (laravel-lang) + errors.php con i messaggi degli errori API
├─ bootstrap/providers.php          Registrazione dei provider dei moduli
├─ routes/web.php                   Nessuna rotta web: l'applicazione espone solo API (/up per il controllo di salute)
└─ tests/
   ├─ Feature/<Modulo>/             Test degli endpoint
   ├─ Unit/<Modulo>/                Test di Actions e regole di dominio
   └─ Arch/                         Test architetturali (preset php e security; confini tra moduli)
```

## Flusso di una richiesta

```
Route → Middleware (auth, ruolo) → Controller → Form Request (validazione)
      → Policy (autorizzazione) → Action (transazione, regole) → Evento di dominio
      → API Resource → risposta JSON
```

## Strumenti di qualità

| Strumento | Configurazione | Comando |
| --- | --- | --- |
| Pest | `phpunit.xml`, `tests/Pest.php` (database `myerp_test`) | `php artisan test` |
| Larastan | `phpstan.neon` (livello 6) | `composer analyse` |
| Pint | `pint.json` (preset laravel) | `composer lint` |

## Contratti tra moduli

| Contratto | Modulo | Usato da | Scopo |
| --- | --- | --- | --- |
| `Core\Settings\Contracts\Settings` | Core | tutti | Impostazioni di sistema |
| `Inventory\Contracts\WarehouseDirectory` | Inventory | Identity | Magazzino attivo, nomi per id |
| `Identity\Contracts\UserDirectory` | Identity | Inventory, Catalog, Customers | Utenti attivi in un magazzino, agent attivi, dati essenziali degli agent per id (`AgentSummary`) |
| `Inventory\Contracts\WarehouseDirectory` | Inventory | Catalog, Customers | Nomi dei magazzini degli agent (assegnazioni, agent dei customer) |

Le chiavi esterne tra tabelle di moduli diversi (es. `user_profiles.warehouse_id`,
`article_assignments.agent_id`) garantiscono
l'integrità nel database; nel codice la lettura passa sempre dal contratto.

## Elenchi

Filtri, ordinamenti e paginazione con `spatie/laravel-query-builder`: ogni controller dichiara
i filtri (`allowedFilters`) e gli ordinamenti (`allowedSorts`) consentiti; qualsiasi altro
parametro restituisce 400. `per_page` è limitato da `Core\Http\PerPage`; le ricerche testuali
usano `Core\Database\Like::contains()`, che rende letterali i caratteri jolly digitati.

## Convenzioni
- Codice in inglese, commenti PHPDoc dettagliati in italiano su ogni classe e metodo.
- Controller senza logica di dominio: le anagrafiche semplici (creazione, modifica,
  attivazione) stanno nel controller, le operazioni con regole o effetti collaterali nelle Actions.
- Un modulo usa un altro modulo solo tramite `Contracts` o eventi.
- Nessun valore operativo nel codice: si legge da `SettingsService` o da `config`.

## Moduli presenti

| Modulo | Stato |
| --- | --- |
| Core – provider base dei moduli | Completato |
| Core – Settings, formato errori | Completato |
| Core – endpoint delle impostazioni (permesso `manage-settings` definito in Identity) | Completato |
| Identity – utenti, ruoli, autenticazione | Completato |
| Identity – ruoli in tabella, account/profilo separati, password temporanea, gestione utenti | Completato |
| Inventory – magazzini | Completato |
| Catalog – categorie, unità di misura, articoli, assegnazioni agli agent | Completato |
| Customers – customer, partita IVA, associazione agli agent | Completato (in verifica) |

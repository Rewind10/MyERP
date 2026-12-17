# Struttura del back-end (`api/`)

Documento vivo: si aggiorna a ogni modulo sviluppato.
Decisioni di riferimento: ADR 0002 (moduli), 0009 (convenzioni), 0015 (API).

## Albero

```
api/
├─ app/
│  ├─ Core/                         Infrastruttura trasversale (non è un modulo di dominio)
│  │  ├─ Settings/                  SettingsService, modello Setting, default da config (ADR 0012)
│  │  ├─ Http/                      Formato errori, risposta base, middleware comuni
│  │  ├─ Exceptions/                Eccezioni di dominio e loro traduzione in HTTP
│  │  └─ Providers/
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
│  └─ myerp.php                     Valori di default delle impostazioni
├─ lang/it/                         Messaggi di validazione ed errori (ADR 0009)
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

## Convenzioni
- Codice in inglese, commenti PHPDoc dettagliati in italiano su ogni classe e metodo.
- Controller senza logica di dominio: tutto passa dalle Actions.
- Un modulo usa un altro modulo solo tramite `Contracts` o eventi.
- Nessun valore operativo nel codice: si legge da `SettingsService` o da `config`.

## Moduli presenti

| Modulo | Stato |
| --- | --- |
| Core – provider base dei moduli | Completato |
| Core – Settings, formato errori | Pianificato – passo 1 |
| Identity | Pianificato – passo 1 |

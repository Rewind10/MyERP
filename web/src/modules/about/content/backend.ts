import { snippet } from './types'

/**
 * Esempi di codice della sezione Back-end (estratti dal codice reale, ridotti).
 * Le descrizioni accanto ai percorsi sono in about.code.*.
 */

export const moduleLoading = [
  snippet(
    'app/Core/Providers/ModuleServiceProvider.php',
    'about.code.baseProvider',
    `
abstract class ModuleServiceProvider extends ServiceProvider
{
    public const API_PREFIX = 'api/v1';

    public function boot(): void
    {
        $modulePath = $this->modulePath();   // ricavata dalla posizione della classe concreta

        $routesFile = $modulePath.'/routes.php';
        if (is_file($routesFile) && ! $this->app->routesAreCached()) {
            Route::prefix(self::API_PREFIX)->middleware('api')->group($routesFile);
        }

        $migrationsPath = $modulePath.'/Database/Migrations';
        if (is_dir($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }
    }
}`,
  ),
  snippet(
    'app/Modules/Replenishment/ReplenishmentServiceProvider.php',
    'about.code.moduleProvider',
    `
class ReplenishmentServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ReplenishmentDirectory::class, EloquentReplenishmentDirectory::class);
    }

    public function boot(): void
    {
        parent::boot();

        // {order} nell'URL si cerca solo tra gli ordini visibili all'utente: un ordine altrui risponde 404
        Route::bind('order', fn (string $value) => OrderAccess::visibleTo(request()->user())->findOrFail((int) $value));
    }
}`,
  ),
  snippet(
    'bootstrap/providers.php',
    'about.code.registration',
    `
App\\Modules\\Replenishment\\ReplenishmentServiceProvider::class,`,
  ),
]

export const dependencyInjection = [
  snippet(
    'app/Modules/Identity/Contracts/UserDirectory.php',
    'about.code.contract',
    `
interface UserDirectory
{
    /** Dati essenziali degli agent indicati, con una sola query. */
    public function agentsByIds(array $ids): array;

    /** Hub a cui è assegnato l'utente, null se nessuno. */
    public function warehouseOf(int $userId): ?int;
}`,
  ),
  snippet(
    'app/Modules/Identity/IdentityServiceProvider.php',
    'about.code.binding',
    `
$this->app->bind(UserDirectory::class, EloquentUserDirectory::class);`,
  ),
  snippet(
    'app/Modules/Replenishment/Actions/SubmitOrder.php',
    'about.code.injection',
    `
public function __construct(
    private readonly OrderWorkflow $workflow,
    private readonly ReplenishmentLimits $limits,
    private readonly UserDirectory $users,   // risolto dal container con EloquentUserDirectory
) {}`,
  ),
]

export const requestFlow = [
  snippet(
    'app/Modules/Replenishment/routes.php',
    'about.code.routes',
    `
Route::middleware(['auth:sanctum', 'can:view-replenishment'])
    ->prefix('replenishment-orders')
    ->group(function () {
        Route::get('/', [ReplenishmentOrderController::class, 'index']);

        // Bozza e invio: agent.
        Route::middleware('can:create-replenishment')->group(function () {
            Route::post('/{order}/submit', [ReplenishmentTransitionController::class, 'submit']);
        });

        // Decisione e spedizione: admin.
        Route::middleware('can:manage-replenishment')->group(function () {
            Route::post('/{order}/accept', [ReplenishmentTransitionController::class, 'accept']);
            Route::post('/{order}/ship', [ReplenishmentTransitionController::class, 'ship']);
        });
    });`,
  ),
  snippet(
    'app/Modules/Replenishment/Actions/SubmitOrder.php',
    'about.code.action',
    `
public function execute(ReplenishmentOrder $order, ?int $userId): ReplenishmentOrder
{
    return DB::transaction(function () use ($order, $userId) {
        // blocca la riga e verifica che il passaggio da bozza a inviato sia consentito
        $order = $this->workflow->lockFor($order, ReplenishmentStatus::Submitted);

        if ($order->lines->isEmpty()) {
            throw new EmptyOrderException;
        }
        $this->limits->assertWithin($order);   // quantità entro i limiti ordinabili

        return $this->workflow->transition($order, ReplenishmentStatus::Submitted, $userId, attributes: [
            'warehouse_id' => $this->users->warehouseOf($order->agent_id) ?? throw new AgentWithoutWarehouseException,
            ...$this->workflow->nextNumber($order),   // RIF-2026-00001
        ]);
    });
}`,
  ),
]

export const uniformErrors = [
  snippet(
    'app/Core/Exceptions/DomainException.php',
    'about.code.domainException',
    `
abstract class DomainException extends RuntimeException
{
    abstract public function errorCode(): string;   // es. "invalid_transition"

    public function status(): int
    {
        return 409;
    }

    public function userMessage(): string
    {
        return __('errors.'.$this->errorCode());   // testo in lang/it/errors.php
    }
}`,
  ),
  snippet(
    'app/Core/Http/ApiExceptionRenderer.php',
    'about.code.renderer',
    `
return match (true) {
    $e instanceof ValidationException => $this->error(422, 'validation_failed', $e->errors()),
    $e instanceof AuthenticationException => $this->error(401, 'unauthenticated'),
    $e instanceof AuthorizationException => $this->error(403, 'forbidden'),
    $e instanceof ModelNotFoundException => $this->error(404, 'not_found'),
    $e instanceof DomainException => $this->error(
        $e->status(), $e->errorCode(), $e->details(), [], $e->userMessage(),
    ),
    default => $this->error(500, 'server_error'),
};`,
  ),
  snippet(
    'POST /api/v1/replenishment-orders/12/submit',
    'about.code.errorResponse',
    `
{
  "error": {
    "code": "replenishment_limit_exceeded",
    "message": "Alcune righe superano la quantità ordinabile (…): verificare le quantità indicate.",
    "details": {
      "lines": [{ "article_id": 12, "requested": "40.000", "max_orderable": "25.000", … }]
    }
  }
}`,
  ),
]

export const sharedOrders = [
  snippet(
    'app/Core/Orders/Models/OrderDocument.php',
    'about.code.orderDocument',
    `
abstract class OrderDocument extends Model
{
    abstract public static function numberPrefix(): string;   // "RIF" oppure "PRE"

    abstract public static function draftStatus(): OrderStatus;

    abstract public function domainEvent(OrderStatus $to, ?int $userId): ?object;

    abstract public function lines(): HasMany;

    abstract public function statusChanges(): HasMany;
}`,
  ),
  snippet(
    'app/Core/Orders/OrderWorkflow.php',
    'about.code.workflow',
    `
public function transition(OrderDocument $order, OrderStatus $to, ?int $userId, ?string $note = null, array $attributes = []): OrderDocument
{
    $from = $order->status;
    $column = $to->timestampColumn();   // es. submitted_at

    $order->update([...$attributes, 'status' => $to, ...($column !== null ? [$column => now()] : [])]);
    $this->record($order, $from, $to, $userId, $note);   // storico del passaggio

    $event = $order->domainEvent($to, $userId);
    if ($event !== null) {
        event($event);   // inviato solo dopo il commit della transazione
    }

    return $order;
}`,
  ),
]

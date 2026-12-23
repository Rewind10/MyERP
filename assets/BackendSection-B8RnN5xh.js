import{Kt as e,Ut as t,Vt as n,Wt as r,Xt as i,Yt as a,bn as o,en as s,gn as c,k as l,sn as u,tn as d,un as f}from"./index-Qm3s8lFP.js";import{n as p,r as m,t as h}from"./AboutHero-DHU2yGes.js";import{n as g,t as _}from"./types-HkYzzfzi.js";import{t as v}from"./AboutSteps-DLbH18Cv.js";import{t as y}from"./AboutTable-D-4GXLRr.js";import{t as b}from"./AboutTree-BvyAh_ZZ.js";import{t as x}from"./AboutDiagram-fzi2ZpRt.js";var S={viewBox:`0 0 860 330`,xmlns:`http://www.w3.org/2000/svg`},C=[`id`],w={class:`title`,x:`250`,y:`46`,"text-anchor":`middle`},T={class:`sub`,x:`250`,y:`66`,"text-anchor":`middle`},E={class:`title`,x:`610`,y:`46`,"text-anchor":`middle`},D={class:`sub`,x:`610`,y:`66`,"text-anchor":`middle`},O=[`x`],k=[`x`],A=[`x`],j={class:`title`,x:`430`,y:`284`,"text-anchor":`middle`},M={class:`sub`,x:`430`,y:`301`,"text-anchor":`middle`},N=[`d`,`marker-end`],P=[`x`,`y`],F={class:`sub`,x:`430`,y:`232`,"text-anchor":`middle`},I=i({__name:`BackendModulesDiagram`,setup(i){let{t:a}=l(),p=u(),m=e=>a(`about.backend.contracts.diagram.${e}`),h=[{key:`identity`,x:20},{key:`catalog`,x:230},{key:`inventory`,x:440},{key:`customers`,x:650}],g=[{d:`M190 82 L120 148`,label:`UserDirectory`,x:122,y:112},{d:`M250 82 L310 148`,label:`ArticleDirectory`,x:288,y:112},{d:`M330 82 L505 148`,label:`StockLedger`,x:410,y:104},{d:`M560 82 L545 148`,label:`StockLedger`,x:560,y:125},{d:`M670 82 L735 148`,label:`CustomerDirectory`,x:712,y:112}];return(i,l)=>(s(),r(x,{label:c(a)(`about.backend.contracts.title`)},{default:f(()=>[(s(),e(`svg`,S,[t(`defs`,null,[t(`marker`,{id:c(p),viewBox:`0 0 10 10`,refX:`9`,refY:`5`,markerWidth:`7`,markerHeight:`7`,orient:`auto`},[...l[0]||=[t(`path`,{class:`arrow-head`,d:`M0 0L10 5L0 10z`},null,-1)]],8,C)]),l[1]||=t(`rect`,{class:`node-hi`,x:`150`,y:`20`,width:`200`,height:`62`,rx:`10`},null,-1),t(`text`,w,o(m(`replenishment`)),1),t(`text`,T,o(m(`replenishmentSub`)),1),l[2]||=t(`rect`,{class:`node-hi`,x:`510`,y:`20`,width:`200`,height:`62`,rx:`10`},null,-1),t(`text`,E,o(m(`fulfillment`)),1),t(`text`,D,o(m(`fulfillmentSub`)),1),(s(),e(n,null,d(h,e=>t(`g`,{key:e.key},[t(`rect`,{class:`node`,x:e.x,y:`150`,width:`190`,height:`62`,rx:`10`},null,8,O),t(`text`,{class:`title`,x:e.x+95,y:`176`,"text-anchor":`middle`},o(m(e.key)),9,k),t(`text`,{class:`sub`,x:e.x+95,y:`196`,"text-anchor":`middle`},o(m(`${e.key}Sub`)),9,A)])),64)),l[3]||=t(`rect`,{class:`node-dashed`,x:`20`,y:`262`,width:`820`,height:`50`,rx:`10`},null,-1),t(`text`,j,o(m(`core`)),1),t(`text`,M,o(m(`coreSub`)),1),(s(),e(n,null,d(g,e=>t(`g`,{key:e.d},[t(`path`,{class:`arrow`,d:e.d,"marker-end":`url(#${c(p)})`},null,8,N),t(`text`,{class:`sub`,x:e.x,y:e.y},o(e.label),9,P)])),64)),l[4]||=t(`path`,{class:`arrow-muted`,d:`M422 181 L438 181`},null,-1),t(`text`,F,o(m(`between`)),1)]))]),_:1},8,[`label`]))}}),L=[_(`app/Core/Providers/ModuleServiceProvider.php`,`about.code.baseProvider`,`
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
}`),_(`app/Modules/Replenishment/ReplenishmentServiceProvider.php`,`about.code.moduleProvider`,`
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
}`),_(`bootstrap/providers.php`,`about.code.registration`,`
App\\Modules\\Replenishment\\ReplenishmentServiceProvider::class,`)],R=[_(`app/Modules/Identity/Contracts/UserDirectory.php`,`about.code.contract`,`
interface UserDirectory
{
    /** Dati essenziali degli agent indicati, con una sola query. */
    public function agentsByIds(array $ids): array;

    /** Hub a cui è assegnato l'utente, null se nessuno. */
    public function warehouseOf(int $userId): ?int;
}`),_(`app/Modules/Identity/IdentityServiceProvider.php`,`about.code.binding`,`
$this->app->bind(UserDirectory::class, EloquentUserDirectory::class);`),_(`app/Modules/Replenishment/Actions/SubmitOrder.php`,`about.code.injection`,`
public function __construct(
    private readonly OrderWorkflow $workflow,
    private readonly ReplenishmentLimits $limits,
    private readonly UserDirectory $users,   // risolto dal container con EloquentUserDirectory
) {}`)],z=[_(`app/Modules/Replenishment/routes.php`,`about.code.routes`,`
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
    });`),_(`app/Modules/Replenishment/Actions/SubmitOrder.php`,`about.code.action`,`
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
}`)],B=[_(`app/Core/Exceptions/DomainException.php`,`about.code.domainException`,`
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
}`),_(`app/Core/Http/ApiExceptionRenderer.php`,`about.code.renderer`,`
return match (true) {
    $e instanceof ValidationException => $this->error(422, 'validation_failed', $e->errors()),
    $e instanceof AuthenticationException => $this->error(401, 'unauthenticated'),
    $e instanceof AuthorizationException => $this->error(403, 'forbidden'),
    $e instanceof ModelNotFoundException => $this->error(404, 'not_found'),
    $e instanceof DomainException => $this->error(
        $e->status(), $e->errorCode(), $e->details(), [], $e->userMessage(),
    ),
    default => $this->error(500, 'server_error'),
};`),_(`POST /api/v1/replenishment-orders/12/submit`,`about.code.errorResponse`,`
{
  "error": {
    "code": "replenishment_limit_exceeded",
    "message": "Alcune righe superano la quantità ordinabile (…): verificare le quantità indicate.",
    "details": {
      "lines": [{ "article_id": 12, "requested": "40.000", "max_orderable": "25.000", … }]
    }
  }
}`)],V=[_(`app/Core/Orders/Models/OrderDocument.php`,`about.code.orderDocument`,`
abstract class OrderDocument extends Model
{
    abstract public static function numberPrefix(): string;   // "RIF" oppure "PRE"

    abstract public static function draftStatus(): OrderStatus;

    abstract public function domainEvent(OrderStatus $to, ?int $userId): ?object;

    abstract public function lines(): HasMany;

    abstract public function statusChanges(): HasMany;
}`),_(`app/Core/Orders/OrderWorkflow.php`,`about.code.workflow`,`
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
}`)],H=i({__name:`BackendSection`,setup(t){let r=[`pi pi-globe`,`pi pi-lock`,`pi pi-check-square`,`pi pi-arrows-h`,`pi pi-bolt`,`pi pi-database`,`pi pi-code`];return(t,i)=>(s(),e(n,null,[a(h,{section:`backend`}),a(m,{section:`backend`,block:`structure`},{default:f(()=>[a(b,{source:`about.backend.structure`})]),_:1}),a(m,{section:`backend`,block:`loading`},{default:f(()=>[a(g,{snippets:c(L)},null,8,[`snippets`])]),_:1}),a(m,{section:`backend`,block:`contracts`},{default:f(()=>[a(I),a(y,{source:`about.backend.contracts`,columns:[`name`,`module`,`purpose`],"mono-first":``})]),_:1}),a(m,{section:`backend`,block:`di`},{default:f(()=>[a(g,{snippets:c(R)},null,8,[`snippets`])]),_:1}),a(m,{section:`backend`,block:`request`},{default:f(()=>[a(v,{source:`about.backend.request.steps`,icons:r}),a(g,{snippets:c(z)},null,8,[`snippets`])]),_:1}),a(m,{section:`backend`,block:`errors`},{default:f(()=>[a(g,{snippets:c(B)},null,8,[`snippets`])]),_:1}),a(m,{section:`backend`,block:`orders`},{default:f(()=>[a(g,{snippets:c(V)},null,8,[`snippets`])]),_:1}),a(m,{section:`backend`,block:`i18n`}),a(m,{section:`backend`,block:`quality`}),a(p,{section:`backend`})],64))}});export{H as default};
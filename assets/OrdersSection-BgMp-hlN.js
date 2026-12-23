import{A as e,Gt as t,Kt as n,Ut as r,Vt as i,Xt as a,Yt as o,bn as s,en as c,gn as l,k as u,tn as d,un as f}from"./index-Qm3s8lFP.js";import{t as p}from"./config-DGgsjVDD.js";import{t as m}from"./config-DrRECtNE.js";import{n as h,r as g,t as _}from"./AboutHero-DHU2yGes.js";import{n as v,t as y}from"./types-HkYzzfzi.js";import{t as b}from"./AboutSteps-DLbH18Cv.js";import{t as x}from"./AboutTable-D-4GXLRr.js";import{t as S}from"./OrderStatusTag-_PV4c_9H.js";var C={class:`state-flow`},w={class:`line`},T={key:0,class:`link`},E={class:`branch`},D={class:`link`},O=e(a({__name:`StateFlow`,props:{title:{},config:{},steps:{},branch:{}},setup(e){let{t:a}=u(),l=e=>a(`about.orders.lifecycle.actors.${e}`);return(a,u)=>(c(),n(`div`,C,[r(`h3`,null,s(e.title),1),r(`ol`,w,[(c(!0),n(i,null,d(e.steps,(i,a)=>(c(),n(`li`,{key:i.status},[a>0?(c(),n(`span`,T,[r(`small`,null,s(i.actor?l(i.actor):``),1),u[0]||=r(`i`,{class:`pi pi-arrow-right`,"aria-hidden":`true`},null,-1)])):t(``,!0),o(S,{config:e.config,status:i.status},null,8,[`config`,`status`])]))),128))]),r(`div`,E,[o(S,{config:e.config,status:e.branch.from},null,8,[`config`,`status`]),r(`span`,D,[r(`small`,null,s(l(e.branch.actor)),1),u[1]||=r(`i`,{class:`pi pi-arrow-right`,"aria-hidden":`true`},null,-1)]),o(S,{config:e.config,status:e.branch.status},null,8,[`config`,`status`])])]))}}),[[`__scopeId`,`data-v-492b6ebc`]]),k=[y(`app/Modules/Replenishment/Enums/ReplenishmentStatus.php`,`about.code.statusEnum`,`
enum ReplenishmentStatus: string implements OrderStatus
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Shipped = 'shipped';
    case Received = 'received';

    /** Passaggi consentiti da ogni stato. */
    public function transitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted],
            self::Submitted => [self::Accepted, self::Rejected],
            self::Accepted => [self::Shipped],
            self::Shipped => [self::Received],
            self::Rejected, self::Received => [],
        };
    }

    public function canTransitionTo(OrderStatus $next): bool
    {
        return in_array($next, $this->transitions(), true);
    }
}`)],A=[y(`app/Modules/Replenishment/Actions/AcceptOrder.php`,`about.code.acceptOrder`,`
public function execute(ReplenishmentOrder $order, ?int $userId): ReplenishmentOrder
{
    return DB::transaction(function () use ($order, $userId) {
        $order = $this->workflow->lockFor($order, ReplenishmentStatus::Accepted);
        $this->limits->assertWithin($order);   // i limiti si ricontrollano: nel frattempo possono essere cambiati

        // impegno della merce in sede tramite il contratto del modulo Inventory
        $this->stock->reserveAtHeadquarters($order->quantities(), ReplenishmentOrder::referenceType(), $order->id, $userId);

        return $this->workflow->transition($order, ReplenishmentStatus::Accepted, $userId);
    });
}`)],j=[y(`app/Core/Orders/Events/OrderEvent.php`,`about.code.orderEvent`,`
abstract class OrderEvent implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $orderId,
        public readonly ?int $userId,
    ) {}
}

// Un evento per passaggio: ReplenishmentOrderSubmitted, …Accepted, …Shipped, …Received, …Rejected`)],M={class:`flows`},N=e(a({__name:`OrdersSection`,setup(e){let{t}=u(),a=[{status:`draft`},{status:`submitted`,actor:`agent`},{status:`accepted`,actor:`admin`},{status:`shipped`,actor:`admin`},{status:`received`,actor:`operator`}],s=[{status:`draft`},{status:`submitted`,actor:`agent`},{status:`in_preparation`,actor:`operator`},{status:`prepared`,actor:`operator`},{status:`shipped`,actor:`operator`}],d=[`pi pi-bolt`,`pi pi-megaphone`,`pi pi-sitemap`,`pi pi-list`,`pi pi-envelope`,`pi pi-clock`];return(e,u)=>(c(),n(i,null,[o(_,{section:`orders`}),o(g,{section:`orders`,block:`lifecycle`},{default:f(()=>[r(`div`,M,[o(O,{title:l(t)(`about.orders.lifecycle.replenishment`),config:l(m),steps:a,branch:{from:`submitted`,status:`rejected`,actor:`admin`}},null,8,[`title`,`config`]),o(O,{title:l(t)(`about.orders.lifecycle.picking`),config:l(p),steps:s,branch:{from:`submitted`,status:`rejected`,actor:`operator`}},null,8,[`title`,`config`])]),o(v,{snippets:l(k)},null,8,[`snippets`])]),_:1}),o(g,{section:`orders`,block:`stock`},{default:f(()=>[o(x,{source:`about.orders.stock`,columns:[`transition`,`effect`]}),o(v,{snippets:l(A)},null,8,[`snippets`])]),_:1}),o(g,{section:`orders`,block:`rules`}),o(g,{section:`orders`,block:`events`},{default:f(()=>[o(b,{source:`about.orders.events.steps`,icons:d}),o(v,{snippets:l(j)},null,8,[`snippets`])]),_:1}),o(h,{section:`orders`})],64))}}),[[`__scopeId`,`data-v-1f2a0ca1`]]);export{N as default};
import { snippet } from './types'

/**
 * Esempi di codice della sezione Ordini (estratti dal codice reale, ridotti).
 * Le descrizioni accanto ai percorsi sono in about.code.*.
 */

export const orderStates = [
  snippet(
    'app/Modules/Replenishment/Enums/ReplenishmentStatus.php',
    'about.code.statusEnum',
    `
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
}`,
  ),
]

export const stockEffects = [
  snippet(
    'app/Modules/Replenishment/Actions/AcceptOrder.php',
    'about.code.acceptOrder',
    `
public function execute(ReplenishmentOrder $order, ?int $userId): ReplenishmentOrder
{
    return DB::transaction(function () use ($order, $userId) {
        $order = $this->workflow->lockFor($order, ReplenishmentStatus::Accepted);
        $this->limits->assertWithin($order);   // i limiti si ricontrollano: nel frattempo possono essere cambiati

        // impegno della merce in sede tramite il contratto del modulo Inventory
        $this->stock->reserveAtHeadquarters($order->quantities(), ReplenishmentOrder::referenceType(), $order->id, $userId);

        return $this->workflow->transition($order, ReplenishmentStatus::Accepted, $userId);
    });
}`,
  ),
]

export const domainEvents = [
  snippet(
    'app/Core/Orders/Events/OrderEvent.php',
    'about.code.orderEvent',
    `
abstract class OrderEvent implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $orderId,
        public readonly ?int $userId,
    ) {}
}

// Un evento per passaggio: ReplenishmentOrderSubmitted, …Accepted, …Shipped, …Received, …Rejected`,
  ),
]

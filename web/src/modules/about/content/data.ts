import { snippet } from './types'

/**
 * Esempi di codice della sezione Dati e giacenze (estratti dal codice reale, ridotti).
 * Le descrizioni accanto ai percorsi sono in about.code.*.
 */

export const stockSchema = [
  snippet(
    'app/Modules/Inventory/Database/Migrations/…_create_stock_levels_table.php',
    'about.code.stockSchema',
    `
Schema::create('stock_levels', function (Blueprint $table) {
    $table->id();
    $table->foreignId('article_id')->constrained()->restrictOnDelete();
    $table->foreignId('warehouse_id')->nullable()->constrained()->restrictOnDelete();
    $table->foreignId('agent_id')->nullable()->constrained('users')->restrictOnDelete();
    $table->decimal('on_hand', 12, 3)->default(0);
    $table->decimal('reserved', 12, 3)->default(0);
    $table->decimal('available', 12, 3)->storedAs('on_hand - reserved');
    $table->unsignedBigInteger('warehouse_key')->storedAs('ifnull(warehouse_id, 0)');
    $table->unsignedBigInteger('agent_key')->storedAs('ifnull(agent_id, 0)');
    $table->timestamps();

    $table->unique(['article_id', 'warehouse_key', 'agent_key']);
});

DB::statement('ALTER TABLE stock_levels ADD CONSTRAINT stock_levels_on_hand_check CHECK (on_hand >= 0)');
DB::statement('ALTER TABLE stock_levels ADD CONSTRAINT stock_levels_reserved_check CHECK (reserved >= 0 AND reserved <= on_hand)');`,
  ),
]

export const stockConcurrency = [
  snippet(
    'app/Modules/Inventory/Services/StockService.php',
    'about.code.stockOperations',
    `
// Ogni operazione del contratto StockLedger è una chiamata al metodo comune move():
// colonna da verificare, segno della variazione di giacenza e di impegnato, tipo di movimento.
public function reserveAtHeadquarters(array $quantities, string $referenceType, int $referenceId, ?int $userId): void
{
    $this->move(null, null, $quantities, 'available', 0, 1, StockMovementType::ReplenishmentReserved, $referenceType, $referenceId, $userId);
}

public function shipFromHub(int $warehouseId, int $agentId, array $quantities, string $referenceType, int $referenceId, ?int $userId): void
{
    $this->move($warehouseId, $agentId, $quantities, 'reserved', -1, -1, StockMovementType::PickingShipped, $referenceType, $referenceId, $userId);
}`,
  ),
  snippet(
    'app/Modules/Inventory/Services/StockService.php',
    'about.code.stockMove',
    `
private function move(?int $warehouseId, ?int $agentId, array $quantities, ?string $coveredBy, int $onHandSign, int $reservedSign, /* … */): void
{
    DB::transaction(function () use (/* … */) {
        $levels = $this->lockLevels(array_keys($quantities), $warehouseId, $agentId);

        // verifica DOPO il blocco: nessun altro può cambiare queste righe fino al commit
        if ($coveredBy !== null) {
            $short = array_keys(array_filter($quantities, fn (string $quantity, int $articleId) =>
                Quantity::toThousandths((string) $levels[$articleId]->getAttribute($coveredBy)) < Quantity::toThousandths($quantity),
                ARRAY_FILTER_USE_BOTH));
            if ($short !== []) {
                throw new InsufficientStockException($short);
            }
        }

        foreach ($quantities as $articleId => $quantity) {
            $change = Quantity::toThousandths($quantity);
            $this->record($levels[$articleId], $onHandSign * $change, $reservedSign * $change, $type, [/* riferimento */]);
        }
    });
}

private function lockLevels(array $articleIds, ?int $warehouseId, ?int $agentId): array
{
    StockLevel::query()->insertOrIgnore(/* righe mancanti a zero */);

    return StockLevel::query()
        ->whereIn('article_id', $articleIds)
        ->where('warehouse_key', $warehouseId ?? 0)
        ->where('agent_key', $agentId ?? 0)
        ->orderBy('id')   // sempre lo stesso ordine: nessun deadlock
        ->lockForUpdate()
        ->get()->keyBy('article_id')->all();
}`,
  ),
]

export const exactQuantities = [
  snippet(
    'app/Core/Support/Quantity.php',
    'about.code.quantity',
    `
final class Quantity
{
    public const SCALE = 3;          // cifre decimali, come le colonne decimal(12, 3)
    private const FACTOR = 1000;     // millesimi in un'unità

    /** "12.5" → 12500, "-0.25" → -250 */
    public static function toThousandths(string|int|float $value): int
    {
        $text = is_float($value) ? number_format($value, self::SCALE, '.', '') : trim((string) $value);
        $negative = str_starts_with($text, '-');
        [$integer, $fraction] = array_pad(explode('.', ltrim($text, '+-'), 2), 2, '');
        $fraction = substr(str_pad($fraction, self::SCALE, '0'), 0, self::SCALE);
        $thousandths = (int) ($integer === '' ? '0' : $integer) * self::FACTOR + (int) $fraction;

        return $negative ? -$thousandths : $thousandths;
    }

    /** 12500 → "12.500" */
    public static function fromThousandths(int $thousandths): string { /* … */ }
}`,
  ),
]

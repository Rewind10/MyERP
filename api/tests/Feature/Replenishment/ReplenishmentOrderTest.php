<?php

use App\Modules\Catalog\Models\Article;
use App\Modules\Catalog\Models\ArticleAssignment;
use App\Modules\Catalog\Models\Unit;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\StockLevel;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Replenishment\Events\ReplenishmentOrderSubmitted;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;

/*
|--------------------------------------------------------------------------
| Ordini di rifornimento
|--------------------------------------------------------------------------
*/

/**
 * Scenario di base: hub, agent assegnato all'hub, articolo a pezzi assegnato all'agent
 * con il massimo indicato e giacenza della sede.
 *
 * @return array{hub: Warehouse, agent: User, article: Article}
 */
function replenishmentScenario(string $maxStock = '120', string $headquarters = '80'): array
{
    $hub = Warehouse::factory()->create();
    $agent = User::factory()->withProfile(['warehouse_id' => $hub->id])->create();
    $article = Article::factory()->create(['unit_id' => Unit::factory()->decimals(0)->create()->id]);
    ArticleAssignment::factory()->create(['agent_id' => $agent->id, 'article_id' => $article->id, 'max_stock' => $maxStock]);
    app(StockService::class)->addInitialStock($article->id, null, null, $headquarters);

    return ['hub' => $hub, 'agent' => $agent, 'article' => $article];
}

/**
 * Bozza dell'agent con una riga, creata tramite le API.
 */
function draftWithLine(User $agent, Article $article, int|string $quantity): int
{
    Sanctum::actingAs($agent);
    $orderId = test()->postJson('/api/v1/replenishment-orders')->assertCreated()->json('data.id');
    test()->postJson("/api/v1/replenishment-orders/{$orderId}/lines", [
        'article_id' => $article->id,
        'quantity' => $quantity,
    ])->assertOk();

    return $orderId;
}

/**
 * Giacenza di un'ubicazione per l'articolo.
 */
function stockOf(Article $article, ?int $warehouseId = null, ?int $agentId = null): ?StockLevel
{
    return StockLevel::query()
        ->where('article_id', $article->id)
        ->where('warehouse_key', $warehouseId ?? 0)
        ->where('agent_key', $agentId ?? 0)
        ->first();
}

it('percorre il flusso completo muovendo le giacenze', function () {
    ['hub' => $hub, 'agent' => $agent, 'article' => $article] = replenishmentScenario();
    $orderId = draftWithLine($agent, $article, 50);

    $this->postJson("/api/v1/replenishment-orders/{$orderId}/submit")
        ->assertOk()
        ->assertJsonPath('data.status', 'submitted')
        ->assertJsonPath('data.number', sprintf('RIF-%s-00001', now()->format('Y')));

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->postJson("/api/v1/replenishment-orders/{$orderId}/accept")
        ->assertOk()
        ->assertJsonPath('data.status', 'accepted')
        ->assertJsonPath('data.actions', ['ship']);
    expect(stockOf($article)?->reserved)->toBe('50.000')
        ->and(stockOf($article)?->available)->toBe('30.000');

    $this->postJson("/api/v1/replenishment-orders/{$orderId}/ship")->assertOk()->assertJsonPath('data.status', 'shipped');
    expect(stockOf($article)?->on_hand)->toBe('30.000')
        ->and(stockOf($article)?->reserved)->toBe('0.000');

    Sanctum::actingAs(User::factory()->operator()->withProfile(['warehouse_id' => $hub->id])->create());
    $this->postJson("/api/v1/replenishment-orders/{$orderId}/receive")
        ->assertOk()
        ->assertJsonPath('data.status', 'received')
        ->assertJsonCount(5, 'data.history');
    expect(stockOf($article, $hub->id, $agent->id)?->on_hand)->toBe('50.000')
        ->and(StockMovement::query()->where('reference_type', 'replenishment_order')->where('reference_id', $orderId)->count())->toBe(3);
});

it('applica il doppio limite: massimo dell\'agent e disponibile della sede', function () {
    ['hub' => $hub, 'agent' => $agent, 'article' => $article] = replenishmentScenario('120', '80');

    // Massimo 120, richiesta 100, disponibile in sede 80: rifiutato.
    $orderId = draftWithLine($agent, $article, 100);
    $this->getJson("/api/v1/replenishment-orders/{$orderId}")
        ->assertOk()
        ->assertJsonPath('data.lines.0.limit.max_orderable', '80.000');
    $this->postJson("/api/v1/replenishment-orders/{$orderId}/submit")
        ->assertConflict()
        ->assertJsonPath('error.code', 'replenishment_limit_exceeded')
        ->assertJsonPath('error.details.lines.0.max_orderable', '80.000');

    // Con 40 pezzi già nell'hub l'ordinabile scende a 80 anche col disponibile più alto.
    app(StockService::class)->addInitialStock($article->id, null, null, '200');
    app(StockService::class)->addInitialStock($article->id, $hub->id, $agent->id, '40');
    $this->putJson("/api/v1/replenishment-orders/{$orderId}/lines/".$this->getJson("/api/v1/replenishment-orders/{$orderId}")->json('data.lines.0.id'), [
        'quantity' => 90,
    ])->assertOk()->assertJsonPath('data.lines.0.limit.max_orderable', '80.000');
    $this->postJson("/api/v1/replenishment-orders/{$orderId}/submit")->assertConflict();
});

it('consente una sola bozza per agent e la modifica solo finché è in bozza', function () {
    ['agent' => $agent, 'article' => $article] = replenishmentScenario();
    $orderId = draftWithLine($agent, $article, 5);

    $this->postJson('/api/v1/replenishment-orders')
        ->assertConflict()
        ->assertJsonPath('error.code', 'draft_already_exists')
        ->assertJsonPath('error.details.order_id', $orderId);

    $this->postJson("/api/v1/replenishment-orders/{$orderId}/submit")->assertOk();
    $this->putJson("/api/v1/replenishment-orders/{$orderId}", ['notes' => 'Urgente'])
        ->assertConflict()
        ->assertJsonPath('error.code', 'order_not_editable');

    // Inviato l'ordine, si può aprire una nuova bozza.
    $this->postJson('/api/v1/replenishment-orders')->assertCreated();
});

it('valida le righe della bozza', function () {
    ['agent' => $agent, 'article' => $article] = replenishmentScenario();
    $orderId = draftWithLine($agent, $article, 5);

    $this->postJson("/api/v1/replenishment-orders/{$orderId}/lines", ['article_id' => $article->id, 'quantity' => 1])
        ->assertUnprocessable()
        ->assertJsonStructure(['error' => ['details' => ['article_id']]]);
    $this->postJson("/api/v1/replenishment-orders/{$orderId}/lines", ['article_id' => Article::factory()->create()->id, 'quantity' => 1])
        ->assertUnprocessable()
        ->assertJsonStructure(['error' => ['details' => ['article_id']]]);
    $this->putJson("/api/v1/replenishment-orders/{$orderId}/lines/".$this->getJson("/api/v1/replenishment-orders/{$orderId}")->json('data.lines.0.id'), [
        'quantity' => 1.5,
    ])->assertUnprocessable();
});

it('rifiuta i passaggi non consentiti e rispetta la visibilità', function () {
    ['hub' => $hub, 'agent' => $agent, 'article' => $article] = replenishmentScenario();
    $orderId = draftWithLine($agent, $article, 5);
    $admin = User::factory()->admin()->create();

    // L'admin non vede le bozze; un altro agent non vede l'ordine.
    Sanctum::actingAs($admin);
    $this->getJson("/api/v1/replenishment-orders/{$orderId}")->assertNotFound();
    Sanctum::actingAs(User::factory()->withProfile(['warehouse_id' => $hub->id])->create());
    $this->getJson("/api/v1/replenishment-orders/{$orderId}")->assertNotFound();

    Sanctum::actingAs($agent);
    $this->postJson("/api/v1/replenishment-orders/{$orderId}/submit")->assertOk();
    // L'agent vede il proprio ordine ma non può deciderlo.
    $this->postJson("/api/v1/replenishment-orders/{$orderId}/accept")->assertForbidden();

    Sanctum::actingAs($admin);
    $this->postJson("/api/v1/replenishment-orders/{$orderId}/ship")
        ->assertConflict()
        ->assertJsonPath('error.code', 'invalid_transition');
    $this->postJson("/api/v1/replenishment-orders/{$orderId}/reject", ['reason' => 'Fuori stagione'])
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected')
        ->assertJsonPath('data.rejection_reason', 'Fuori stagione');

    // L'operator vede solo gli ordini spediti al suo hub: questo, rifiutato, non c'è.
    Sanctum::actingAs(User::factory()->operator()->withProfile(['warehouse_id' => $hub->id])->create());
    $this->getJson('/api/v1/replenishment-orders')->assertOk()->assertJsonPath('meta.total', 0);
    $this->getJson("/api/v1/replenishment-orders/{$orderId}")->assertNotFound();
});

it('emette l\'evento di dominio all\'invio e mostra la merce in arrivo', function () {
    Event::fake([ReplenishmentOrderSubmitted::class]);
    ['agent' => $agent, 'article' => $article] = replenishmentScenario();
    $orderId = draftWithLine($agent, $article, 12);

    $this->postJson("/api/v1/replenishment-orders/{$orderId}/submit")->assertOk();

    Event::assertDispatched(ReplenishmentOrderSubmitted::class, fn (ReplenishmentOrderSubmitted $event) => $event->orderId === $orderId);
    $this->getJson('/api/v1/me/articles')
        ->assertOk()
        ->assertJsonPath('data.0.incoming', '12.000');
});

<?php

use App\Modules\Catalog\Models\Article;
use App\Modules\Catalog\Models\Unit;
use App\Modules\Customers\Models\Customer;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\StockLevel;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use Laravel\Sanctum\Sanctum;

/*
|--------------------------------------------------------------------------
| Ordini di prelievo
|--------------------------------------------------------------------------
*/

/**
 * Scenario di base: hub, agent con un cliente, articolo a pezzi con giacenza dell'agent.
 *
 * @return array{hub: Warehouse, agent: User, customer: Customer, article: Article}
 */
function pickingScenario(string $onHand = '30'): array
{
    $hub = Warehouse::factory()->create();
    $agent = User::factory()->withProfile(['warehouse_id' => $hub->id])->create();
    $customer = Customer::factory()->forAgents([$agent->id])->create();
    $article = Article::factory()->create(['unit_id' => Unit::factory()->decimals(0)->create()->id]);
    app(StockService::class)->addInitialStock($article->id, $hub->id, $agent->id, $onHand);

    return ['hub' => $hub, 'agent' => $agent, 'customer' => $customer, 'article' => $article];
}

/**
 * Bozza di prelievo dell'agent con una riga, creata tramite le API.
 */
function pickingDraft(User $agent, Customer $customer, Article $article, int $quantity): int
{
    Sanctum::actingAs($agent);
    $orderId = test()->postJson('/api/v1/picking-orders', ['customer_id' => $customer->id])->assertCreated()->json('data.id');
    test()->postJson("/api/v1/picking-orders/{$orderId}/lines", ['article_id' => $article->id, 'quantity' => $quantity])->assertOk();

    return $orderId;
}

/**
 * Giacenza dell'agent per l'articolo.
 */
function agentStock(Article $article, Warehouse $hub, User $agent): ?StockLevel
{
    return StockLevel::query()
        ->where('article_id', $article->id)
        ->where('warehouse_id', $hub->id)
        ->where('agent_id', $agent->id)
        ->first();
}

it('percorre il flusso completo impegnando e scaricando la giacenza dell\'agent', function () {
    ['hub' => $hub, 'agent' => $agent, 'customer' => $customer, 'article' => $article] = pickingScenario();
    $orderId = pickingDraft($agent, $customer, $article, 10);

    $this->postJson("/api/v1/picking-orders/{$orderId}/submit")
        ->assertOk()
        ->assertJsonPath('data.status', 'submitted')
        ->assertJsonPath('data.number', sprintf('PRE-%s-00001', now()->format('Y')))
        ->assertJsonPath('data.customer.business_name', $customer->business_name);
    expect(agentStock($article, $hub, $agent)?->reserved)->toBe('10.000')
        ->and(agentStock($article, $hub, $agent)?->available)->toBe('20.000');

    Sanctum::actingAs(User::factory()->operator()->withProfile(['warehouse_id' => $hub->id])->create());
    $this->postJson("/api/v1/picking-orders/{$orderId}/start")->assertOk()->assertJsonPath('data.actions', ['prepare']);
    $this->postJson("/api/v1/picking-orders/{$orderId}/prepare")->assertOk()->assertJsonPath('data.actions', ['ship']);
    $this->postJson("/api/v1/picking-orders/{$orderId}/ship")
        ->assertOk()
        ->assertJsonPath('data.status', 'shipped')
        ->assertJsonCount(5, 'data.history');
    expect(agentStock($article, $hub, $agent)?->on_hand)->toBe('20.000')
        ->and(agentStock($article, $hub, $agent)?->reserved)->toBe('0.000');
});

it('non supera il disponibile dell\'agent e accetta solo articoli disponibili', function () {
    ['agent' => $agent, 'customer' => $customer, 'article' => $article] = pickingScenario('30');
    $orderId = pickingDraft($agent, $customer, $article, 40);

    $this->getJson("/api/v1/picking-orders/{$orderId}")->assertOk()->assertJsonPath('data.lines.0.limit.available', '30.000');
    $this->postJson("/api/v1/picking-orders/{$orderId}/submit")
        ->assertConflict()
        ->assertJsonPath('error.code', 'picking_limit_exceeded')
        ->assertJsonPath('error.details.lines.0.available', '30.000');

    $this->postJson("/api/v1/picking-orders/{$orderId}/lines", ['article_id' => Article::factory()->create()->id, 'quantity' => 1])
        ->assertUnprocessable()
        ->assertJsonStructure(['error' => ['details' => ['article_id']]]);
});

it('libera la merce al rifiuto, ammesso solo prima della preparazione', function () {
    ['hub' => $hub, 'agent' => $agent, 'customer' => $customer, 'article' => $article] = pickingScenario();
    $first = pickingDraft($agent, $customer, $article, 10);
    $this->postJson("/api/v1/picking-orders/{$first}/submit")->assertOk();
    $second = pickingDraft($agent, $customer, $article, 5);
    $this->postJson("/api/v1/picking-orders/{$second}/submit")->assertOk();

    Sanctum::actingAs(User::factory()->operator()->withProfile(['warehouse_id' => $hub->id])->create());
    $this->postJson("/api/v1/picking-orders/{$first}/reject", ['reason' => 'Cliente sospeso'])
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected')
        ->assertJsonPath('data.rejection_reason', 'Cliente sospeso');
    expect(agentStock($article, $hub, $agent)?->reserved)->toBe('5.000');

    $this->postJson("/api/v1/picking-orders/{$second}/start")->assertOk();
    $this->postJson("/api/v1/picking-orders/{$second}/reject")
        ->assertConflict()
        ->assertJsonPath('error.code', 'invalid_transition');
});

it('rispetta visibilità, ruoli e clienti dell\'agent', function () {
    ['hub' => $hub, 'agent' => $agent, 'customer' => $customer, 'article' => $article] = pickingScenario();

    // Un cliente non associato all'agent non è selezionabile.
    Sanctum::actingAs($agent);
    $this->postJson('/api/v1/picking-orders', ['customer_id' => Customer::factory()->create()->id])
        ->assertUnprocessable()
        ->assertJsonStructure(['error' => ['details' => ['customer_id']]]);

    $orderId = pickingDraft($agent, $customer, $article, 3);

    // Le bozze restano dell'agent: admin e operator dell'hub non le vedono.
    Sanctum::actingAs(User::factory()->admin()->create());
    $this->getJson("/api/v1/picking-orders/{$orderId}")->assertNotFound();

    Sanctum::actingAs($agent);
    $this->postJson("/api/v1/picking-orders/{$orderId}/submit")->assertOk();
    // L'agent non lavora l'ordine.
    $this->postJson("/api/v1/picking-orders/{$orderId}/start")->assertForbidden();

    // L'admin consulta ma non lavora; l'operator di un altro hub non vede l'ordine.
    Sanctum::actingAs(User::factory()->admin()->create());
    $this->getJson("/api/v1/picking-orders/{$orderId}")->assertOk()->assertJsonPath('data.actions', []);
    $this->postJson("/api/v1/picking-orders/{$orderId}/start")->assertForbidden();
    Sanctum::actingAs(User::factory()->operator()->withProfile(['warehouse_id' => Warehouse::factory()->create()->id])->create());
    $this->getJson("/api/v1/picking-orders/{$orderId}")->assertNotFound();
});

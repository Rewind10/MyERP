<?php

use App\Modules\Catalog\Models\Article;
use App\Modules\Catalog\Models\ArticleAssignment;
use App\Modules\Catalog\Models\Unit;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\StockLevel;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use Laravel\Sanctum\Sanctum;

/*
|--------------------------------------------------------------------------
| Giacenze, movimenti e rettifiche inventariali della sede
|--------------------------------------------------------------------------
*/

/**
 * Agent assegnato a un hub, con una giacenza iniziale dell'articolo indicato.
 */
function agentWithStock(Warehouse $warehouse, Article $article, string $quantity): User
{
    $agent = User::factory()->withProfile(['warehouse_id' => $warehouse->id])->create();
    app(StockService::class)->addInitialStock($article->id, $warehouse->id, $agent->id, $quantity);

    return $agent;
}

it('rettifica la giacenza della sede con la quantità contata', function () {
    $article = Article::factory()->create();
    app(StockService::class)->addInitialStock($article->id, null, null, '40');
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/stock-adjustments', [
        'article_id' => $article->id,
        'counted_quantity' => 35,
        'reason' => 'damaged',
    ])
        ->assertCreated()
        ->assertJsonPath('data.type', 'adjustment')
        ->assertJsonPath('data.location', 'headquarters')
        ->assertJsonPath('data.on_hand_change', '-5.000')
        ->assertJsonPath('data.on_hand_after', '35.000')
        ->assertJsonPath('data.user.id', $admin->id);

    $this->getJson("/api/v1/articles/{$article->id}")
        ->assertOk()
        ->assertJsonPath('data.headquarters_stock.on_hand', '35.000')
        ->assertJsonPath('data.headquarters_stock.available', '35.000');

    // Stessa quantità: nessuna rettifica da registrare.
    $this->postJson('/api/v1/stock-adjustments', [
        'article_id' => $article->id,
        'counted_quantity' => 35,
        'reason' => 'physical_count',
    ])->assertConflict()->assertJsonPath('error.code', 'adjustment_without_change');
});

it('crea la giacenza della sede alla prima rettifica', function () {
    $article = Article::factory()->create();
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/v1/stock-adjustments', [
        'article_id' => $article->id,
        'counted_quantity' => 12,
        'reason' => 'physical_count',
    ])->assertCreated()->assertJsonPath('data.on_hand_change', '12.000');

    expect(StockLevel::query()->headquarters()->where('article_id', $article->id)->count())->toBe(1);
});

it('valida decimali, causale e nota della rettifica', function () {
    $pieces = Article::factory()->create(['unit_id' => Unit::factory()->decimals(0)->create()->id]);
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/v1/stock-adjustments', [
        'article_id' => $pieces->id,
        'counted_quantity' => 2.5,
        'reason' => 'other',
    ])
        ->assertUnprocessable()
        ->assertJsonStructure(['error' => ['details' => ['counted_quantity', 'note']]]);

    $this->postJson('/api/v1/stock-adjustments', [
        'article_id' => 999999,
        'counted_quantity' => -1,
        'reason' => 'unknown',
    ])
        ->assertUnprocessable()
        ->assertJsonStructure(['error' => ['details' => ['article_id', 'counted_quantity', 'reason']]]);
});

it('non scende sotto la quantità impegnata', function () {
    $article = Article::factory()->create();
    $level = app(StockService::class)->addInitialStock($article->id, null, null, '10');
    // L'impegnato arriverà con gli ordini (passo 5): qui si imposta direttamente.
    $level->update(['reserved' => '6']);
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/v1/stock-adjustments', [
        'article_id' => $article->id,
        'counted_quantity' => 4,
        'reason' => 'lost',
    ])
        ->assertConflict()
        ->assertJsonPath('error.code', 'stock_below_reserved');
});

it('riserva la rettifica all\'admin', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/stock-adjustments', [
        'article_id' => Article::factory()->create()->id,
        'counted_quantity' => 1,
        'reason' => 'physical_count',
    ])->assertForbidden();
});

it('mostra le giacenze secondo il ruolo', function () {
    $article = Article::factory()->create();
    $hub = Warehouse::factory()->create();
    $otherHub = Warehouse::factory()->create();
    app(StockService::class)->addInitialStock($article->id, null, null, '100');
    $agent = agentWithStock($hub, $article, '5');
    agentWithStock($hub, $article, '7');
    agentWithStock($otherHub, $article, '9');
    $operator = User::factory()->operator()->withProfile(['warehouse_id' => $hub->id])->create();

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->getJson('/api/v1/stock-levels')->assertOk()->assertJsonPath('meta.total', 4);
    $this->getJson('/api/v1/stock-levels?filter[location]=headquarters')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.article.id', $article->id);

    // L'agent vede solo la propria giacenza, anche chiedendo la sede.
    Sanctum::actingAs($agent);
    $this->getJson('/api/v1/stock-levels?filter[location]=headquarters')->assertOk()->assertJsonPath('meta.total', 0);
    $this->getJson('/api/v1/stock-levels')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.on_hand', '5.000')
        ->assertJsonPath('data.0.warehouse.id', $hub->id);

    // L'operator vede le giacenze del suo hub, di tutti gli agent.
    Sanctum::actingAs($operator);
    $this->getJson('/api/v1/stock-levels')->assertOk()->assertJsonPath('meta.total', 2);
    $this->getJson('/api/v1/stock-movements')->assertOk()->assertJsonPath('meta.total', 2);

    Sanctum::actingAs(User::factory()->su()->create());
    $this->getJson('/api/v1/stock-levels')->assertForbidden();
});

it('filtra le giacenze esaurite e i movimenti per tipo', function () {
    $empty = Article::factory()->create();
    $full = Article::factory()->create();
    app(StockService::class)->addInitialStock($empty->id, null, null, '0');
    app(StockService::class)->addInitialStock($full->id, null, null, '3');
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->getJson('/api/v1/stock-levels?filter[out_of_stock]=1')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.article.id', $empty->id);

    $this->postJson('/api/v1/stock-adjustments', ['article_id' => $full->id, 'counted_quantity' => 2, 'reason' => 'lost']);

    $this->getJson('/api/v1/stock-movements?filter[type]=adjustment')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.reason', 'lost');
    $this->getJson("/api/v1/stock-movements?filter[article_id]={$full->id}")
        ->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.type', 'adjustment');
});

it('riporta la giacenza dell\'agent negli articoli assegnati', function () {
    $hub = Warehouse::factory()->create();
    $stocked = Article::factory()->create();
    $agent = agentWithStock($hub, $stocked, '8');
    ArticleAssignment::factory()->create(['agent_id' => $agent->id, 'article_id' => $stocked->id]);
    ArticleAssignment::factory()->create(['agent_id' => $agent->id]);
    Sanctum::actingAs($agent);

    $this->getJson('/api/v1/me/articles?sort=-available')
        ->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.stock.on_hand', '8.000')
        ->assertJsonPath('data.1.stock.on_hand', '0.000');

    $this->getJson('/api/v1/me/articles?filter[out_of_stock]=1')
        ->assertOk()
        ->assertJsonPath('meta.total', 1);
});

it('blocca il cambio di unità di un articolo con movimenti', function () {
    $article = Article::factory()->create();
    app(StockService::class)->addInitialStock($article->id, null, null, '1');
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->putJson("/api/v1/articles/{$article->id}", [
        'sku' => $article->sku,
        'name' => $article->name,
        'category_id' => $article->category_id,
        'unit_id' => Unit::factory()->create()->id,
    ])
        ->assertUnprocessable()
        ->assertJsonStructure(['error' => ['details' => ['unit_id']]]);
});

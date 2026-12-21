<?php

use App\Modules\Catalog\Models\Article;
use App\Modules\Catalog\Models\ArticleAssignment;
use App\Modules\Catalog\Models\Unit;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use Laravel\Sanctum\Sanctum;

/*
|--------------------------------------------------------------------------
| Assegnazione degli articoli agli agent
|--------------------------------------------------------------------------
*/

it('assegna un articolo a un agent con il suo magazzino nella risposta', function () {
    $warehouse = Warehouse::factory()->create(['name' => 'Magazzino Lecco']);
    $agent = User::factory()->withProfile(['warehouse_id' => $warehouse->id])->create();
    $article = Article::factory()->create();
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/v1/article-assignments', [
        'article_id' => $article->id,
        'agent_id' => $agent->id,
        'max_stock' => 50,
    ])
        ->assertCreated()
        ->assertJsonPath('data.agent.warehouse.name', 'Magazzino Lecco')
        ->assertJsonPath('data.max_stock', '50.000');

    // Stessa coppia articolo + agent: rifiutata.
    $this->postJson('/api/v1/article-assignments', [
        'article_id' => $article->id,
        'agent_id' => $agent->id,
        'max_stock' => 10,
    ])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['agent_id']]]);
});

it('accetta solo agent attivi e articoli attivi', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/v1/article-assignments', [
        'article_id' => Article::factory()->inactive()->create()->id,
        'agent_id' => User::factory()->operator()->create()->id,
        'max_stock' => 10,
    ])
        ->assertUnprocessable()
        ->assertJsonStructure(['error' => ['details' => ['article_id', 'agent_id']]]);
});

it('rispetta i decimali dell\'unità di misura', function () {
    $pieces = Article::factory()->create(['unit_id' => Unit::factory()->decimals(0)->create()->id]);
    $kilos = Article::factory()->create(['unit_id' => Unit::factory()->decimals(3)->create()->id]);
    $agent = User::factory()->create();
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/v1/article-assignments', ['article_id' => $pieces->id, 'agent_id' => $agent->id, 'max_stock' => 2.5])
        ->assertUnprocessable();

    $this->postJson('/api/v1/article-assignments', ['article_id' => $kilos->id, 'agent_id' => $agent->id, 'max_stock' => 2.5])
        ->assertCreated()
        ->assertJsonPath('data.max_stock', '2.500');
});

it('mostra all\'agent solo i propri articoli', function () {
    $agent = User::factory()->create();
    $other = User::factory()->create();
    ArticleAssignment::factory()->create(['agent_id' => $agent->id]);
    ArticleAssignment::factory()->create(['agent_id' => $other->id]);
    Sanctum::actingAs($agent);

    // Il filtro su un altro agent non allarga l'elenco.
    $this->getJson("/api/v1/me/articles?filter[agent_id]={$other->id}")
        ->assertOk()
        ->assertJsonPath('meta.total', 0);

    $this->getJson('/api/v1/me/articles')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.agent.id', $agent->id);

    $this->getJson('/api/v1/article-assignments')->assertForbidden();
});

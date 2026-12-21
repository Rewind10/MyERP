<?php

use App\Modules\Catalog\Models\Article;
use App\Modules\Catalog\Models\ArticleAssignment;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Unit;
use App\Modules\Identity\Models\User;
use Laravel\Sanctum\Sanctum;

/*
|--------------------------------------------------------------------------
| Articoli (solo admin)
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    Sanctum::actingAs(User::factory()->admin()->create());
});

/**
 * Dati validi per creare un articolo, con eventuali sostituzioni.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function articlePayload(array $overrides = []): array
{
    return [
        'sku' => 'can-0100',
        'name' => 'Penna gel nera',
        'category_id' => Category::factory()->create()->id,
        'unit_id' => Unit::factory()->create()->id,
        'barcode' => '4006381333931',
        ...$overrides,
    ];
}

it('crea un articolo normalizzando il codice', function () {
    $this->postJson('/api/v1/articles', articlePayload())
        ->assertCreated()
        ->assertJsonPath('data.sku', 'CAN-0100')
        ->assertJsonPath('data.barcode', '4006381333931')
        ->assertJsonPath('data.assignments_count', 0);
});

it('rifiuta un EAN non valido e una categoria disattivata', function () {
    $payload = articlePayload([
        'barcode' => '4006381333932',
        'category_id' => Category::factory()->inactive()->create()->id,
    ]);

    $this->postJson('/api/v1/articles', $payload)
        ->assertUnprocessable()
        ->assertJsonStructure(['error' => ['details' => ['barcode', 'category_id']]]);
});

it('filtra e ordina gli elenchi, con il numero di agent assegnati', function () {
    $category = Category::factory()->create();
    $b = Article::factory()->create(['sku' => 'B-1', 'category_id' => $category->id]);
    Article::factory()->create(['sku' => 'A-1', 'category_id' => $category->id]);
    Article::factory()->create(['sku' => 'C-1']);
    ArticleAssignment::factory()->create(['article_id' => $b->id, 'agent_id' => User::factory()->create()->id]);

    $this->getJson("/api/v1/articles?filter[category_id]={$category->id}&sort=-sku")
        ->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.sku', 'B-1')
        ->assertJsonPath('data.0.assignments_count', 1);
});

it('non cambia l\'unità di misura di un articolo assegnato', function () {
    $article = Article::factory()->create();
    ArticleAssignment::factory()->create(['article_id' => $article->id, 'agent_id' => User::factory()->create()->id]);

    $payload = [
        'sku' => $article->sku,
        'name' => $article->name,
        'category_id' => $article->category_id,
        'unit_id' => Unit::factory()->create()->id,
    ];

    $this->putJson("/api/v1/articles/{$article->id}", $payload)
        ->assertUnprocessable()
        ->assertJsonStructure(['error' => ['details' => ['unit_id']]]);
});

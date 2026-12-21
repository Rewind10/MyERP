<?php

use App\Modules\Catalog\Models\Article;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Unit;
use App\Modules\Identity\Models\User;
use Laravel\Sanctum\Sanctum;

/*
|--------------------------------------------------------------------------
| Categorie e unità di misura (solo admin)
|--------------------------------------------------------------------------
*/

it('è riservato all\'admin', function (string $role) {
    Sanctum::actingAs(User::factory()->state(['role' => $role])->create());

    $this->getJson('/api/v1/categories')->assertForbidden();
    $this->getJson('/api/v1/units')->assertForbidden();
})->with(['su', 'agent', 'operator']);

it('crea una categoria con nome univoco e conta i suoi articoli', function () {
    $category = Category::factory()->create(['name' => 'Cancelleria']);
    Article::factory()->count(2)->create(['category_id' => $category->id]);
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/v1/categories', ['name' => 'Cancelleria'])
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed');

    $this->getJson('/api/v1/categories?filter[search]=cancel')
        ->assertOk()
        ->assertJsonPath('data.0.articles_count', 2);
});

it('non cambia i decimali di un\'unità già usata da un articolo', function () {
    $unit = Unit::factory()->create(['code' => 'KG', 'decimals' => 3]);
    Sanctum::actingAs(User::factory()->admin()->create());

    // Non ancora usata: i decimali si possono cambiare.
    $this->putJson("/api/v1/units/{$unit->id}", ['code' => 'kg', 'name' => 'Chilo', 'decimals' => 2])
        ->assertOk()
        ->assertJsonPath('data.code', 'KG')
        ->assertJsonPath('data.decimals', 2);

    Article::factory()->create(['unit_id' => $unit->id]);

    $this->putJson("/api/v1/units/{$unit->id}", ['code' => 'KG', 'name' => 'Chilogrammo', 'decimals' => 3])
        ->assertUnprocessable()
        ->assertJsonStructure(['error' => ['details' => ['decimals']]]);

    // Nome e sigla restano modificabili.
    $this->putJson("/api/v1/units/{$unit->id}", ['code' => 'KG', 'name' => 'Chilogrammo', 'decimals' => 2])
        ->assertOk()
        ->assertJsonPath('data.name', 'Chilogrammo');
});

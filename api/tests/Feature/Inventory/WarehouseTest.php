<?php

use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use Laravel\Sanctum\Sanctum;

/*
|--------------------------------------------------------------------------
| Anagrafica dei magazzini (solo admin)
|--------------------------------------------------------------------------
*/

it('è riservata all\'admin', function (string $role) {
    Sanctum::actingAs(User::factory()->state(['role' => $role])->create());

    $this->getJson('/api/v1/warehouses')->assertForbidden();
})->with(['su', 'agent', 'operator']);

it('elenca i magazzini con filtri, ordinamento e paginazione', function () {
    Warehouse::factory()->create(['code' => 'MAG-B', 'city' => 'Bergamo']);
    Warehouse::factory()->create(['code' => 'MAG-A', 'city' => 'Milano']);
    Warehouse::factory()->inactive()->create(['code' => 'MAG-C']);
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->getJson('/api/v1/warehouses?filter[is_active]=1&sort=code&per_page=1')
        ->assertOk()
        ->assertJsonPath('data.0.code', 'MAG-A')
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.per_page', 1);
});

it('crea un magazzino normalizzando codice e provincia', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/v1/warehouses', [
        'code' => 'mag-co',
        'name' => 'Magazzino Como',
        'address' => 'Via Milano 1',
        'city' => 'Como',
        'province' => 'co',
    ])
        ->assertCreated()
        ->assertJsonPath('data.code', 'MAG-CO')
        ->assertJsonPath('data.province', 'CO');
});

it('non disattiva un magazzino con utenti attivi', function () {
    $warehouse = Warehouse::factory()->create();
    User::factory()->withProfile(['warehouse_id' => $warehouse->id])->create();
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson("/api/v1/warehouses/{$warehouse->id}/deactivate")
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'warehouse_in_use')
        ->assertJsonPath('error.details.active_users', 1);
});

<?php

use App\Modules\Customers\Models\Customer;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use Laravel\Sanctum\Sanctum;

/*
|--------------------------------------------------------------------------
| Customer
|--------------------------------------------------------------------------
*/

/**
 * Dati validi per creare un customer, con eventuali sostituzioni.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function customerPayload(array $overrides = []): array
{
    return [
        'business_name' => 'Alfa Demo Forniture S.r.l.',
        'vat_number' => 'IT 01234567897',
        'address' => 'Via Roma 1',
        'postal_code' => '23900',
        'city' => 'Lecco',
        'province' => 'lc',
        ...$overrides,
    ];
}

it('fa creare il customer all\'agent, che ne diventa l\'agent associato', function () {
    $agent = User::factory()->create();
    Sanctum::actingAs($agent);

    $id = $this->postJson('/api/v1/customers', customerPayload())
        ->assertCreated()
        ->assertJsonPath('data.vat_number', '01234567897')
        ->assertJsonPath('data.province', 'LC')
        ->assertJsonPath('data.agents_count', 1)
        ->assertJsonMissingPath('data.agents')
        ->json('data.id');

    $this->getJson('/api/v1/customers')->assertOk()->assertJsonPath('data.0.id', $id);
});

it('rifiuta una partita IVA non valida o già presente senza rivelare il customer esistente', function () {
    Customer::factory()->create(['vat_number' => '01234567897', 'business_name' => 'Cliente di un altro agent']);
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/customers', customerPayload(['vat_number' => '01234567890']))
        ->assertUnprocessable()
        ->assertJsonStructure(['error' => ['details' => ['vat_number']]]);

    $message = $this->postJson('/api/v1/customers', customerPayload())
        ->assertUnprocessable()
        ->json('error.details.vat_number.0');

    expect($message)->toBe(__('customers.vat_duplicate'))->not->toContain('altro agent');
});

it('mostra all\'agent solo i propri customer', function () {
    $agent = User::factory()->create();
    $own = Customer::factory()->forAgents([$agent->id])->create();
    $other = Customer::factory()->forAgents([User::factory()->create()->id])->create();
    Sanctum::actingAs($agent);

    $this->getJson('/api/v1/customers')->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson("/api/v1/customers/{$own->id}")->assertOk();
    $this->getJson("/api/v1/customers/{$other->id}")->assertNotFound();
    $this->putJson("/api/v1/customers/{$other->id}", customerPayload())->assertNotFound();
});

it('riserva disattivazione e associazioni all\'admin e la creazione all\'agent', function () {
    $agent = User::factory()->create();
    $customer = Customer::factory()->forAgents([$agent->id])->create();

    Sanctum::actingAs($agent);
    $this->postJson("/api/v1/customers/{$customer->id}/deactivate")->assertForbidden();

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->postJson('/api/v1/customers', customerPayload())->assertForbidden();
    $this->postJson("/api/v1/customers/{$customer->id}/deactivate")->assertOk()->assertJsonPath('data.is_active', false);

    Sanctum::actingAs(User::factory()->operator()->create());
    $this->getJson('/api/v1/customers')->assertForbidden();
});

it('permette all\'admin di associare e rimuovere agent, anche fino a nessuno', function () {
    $warehouse = Warehouse::factory()->create(['name' => 'Magazzino Lecco']);
    $first = User::factory()->create();
    $second = User::factory()->withProfile(['warehouse_id' => $warehouse->id])->create();
    $customer = Customer::factory()->forAgents([$first->id])->create();
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson("/api/v1/customers/{$customer->id}/agents", ['agent_id' => $second->id])
        ->assertOk()
        ->assertJsonPath('data.agents_count', 2)
        ->assertJsonPath('data.agents.1.warehouse.name', 'Magazzino Lecco');

    $this->postJson("/api/v1/customers/{$customer->id}/agents", ['agent_id' => $second->id])
        ->assertUnprocessable();

    $this->deleteJson("/api/v1/customers/{$customer->id}/agents/{$first->id}")->assertNoContent();
    $this->deleteJson("/api/v1/customers/{$customer->id}/agents/{$second->id}")->assertNoContent();

    $this->getJson("/api/v1/customers/{$customer->id}")
        ->assertOk()
        ->assertJsonPath('data.agents_count', 0)
        ->assertJsonPath('data.agents', []);
});

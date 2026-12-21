<?php

use App\Modules\Identity\Models\RefreshToken;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\AccountCreated;
use App\Modules\Inventory\Models\Warehouse;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

/*
|--------------------------------------------------------------------------
| Gestione degli utenti: su gestisce gli admin, admin gestisce agent e operator
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    Notification::fake();
    $this->warehouse = Warehouse::factory()->create();
});

it('elenca solo gli utenti che chi agisce può gestire', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->create(); // agent
    User::factory()->operator()->create();
    User::factory()->su()->create();
    Sanctum::actingAs($admin);

    $roles = collect($this->getJson('/api/v1/users')->assertOk()->json('data'))->pluck('role')->unique()->sort()->values();

    expect($roles->all())->toBe(['agent', 'operator']);
});

it('crea un agent con password temporanea e invia l\'email di benvenuto', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $response = $this->postJson('/api/v1/users', [
        'first_name' => 'Anna',
        'last_name' => 'Verdi',
        'email' => 'Anna.Verdi@Example.com',
        'role' => 'agent',
        'warehouse_id' => $this->warehouse->id,
    ])
        ->assertCreated()
        ->assertJsonPath('data.email', 'anna.verdi@example.com')
        ->assertJsonPath('data.must_change_password', true)
        ->assertJsonPath('data.warehouse.name', $this->warehouse->name);

    expect($response->json('meta.temporary_password'))->toBeString()->toHaveLength(12);
    Notification::assertSentTo(User::query()->where('email', 'anna.verdi@example.com')->first(), AccountCreated::class);
});

it('impedisce a un admin di creare un admin o un su', function (string $role) {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/v1/users', [
        'first_name' => 'Test',
        'last_name' => 'Utente',
        'email' => 'test@example.com',
        'role' => $role,
    ])
        ->assertStatus(422)
        ->assertJsonStructure(['error' => ['details' => ['role']]]);
})->with(['admin', 'su']);

it('richiede il magazzino per agent e operator', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/v1/users', [
        'first_name' => 'Test',
        'last_name' => 'Utente',
        'email' => 'test@example.com',
        'role' => 'operator',
    ])
        ->assertStatus(422)
        ->assertJsonStructure(['error' => ['details' => ['warehouse_id']]]);
});

it('non permette di gestire utenti di altri ruoli', function () {
    $otherAdmin = User::factory()->admin()->create();
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->getJson("/api/v1/users/{$otherAdmin->id}")->assertForbidden();
});

it('disattiva un utente chiudendo le sue sessioni', function () {
    $agent = User::factory()->create();
    $agent->createToken('access');
    $agent->refreshTokens()->create([
        'family_id' => (string) str()->uuid(),
        'token_hash' => hash('sha256', 'x'),
        'expires_at' => now()->addHour(),
    ]);
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson("/api/v1/users/{$agent->id}/deactivate")
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    expect($agent->tokens()->count())->toBe(0)
        ->and(RefreshToken::query()->where('user_id', $agent->id)->whereNull('revoked_at')->count())->toBe(0);
});

it('assegna una nuova password temporanea', function () {
    $agent = User::factory()->create();
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson("/api/v1/users/{$agent->id}/reset-password")
        ->assertOk()
        ->assertJsonPath('data.must_change_password', true)
        ->assertJsonStructure(['meta' => ['temporary_password']]);
});

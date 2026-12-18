<?php

use App\Core\Settings\Contracts\Settings;
use App\Modules\Identity\Models\User;
use Laravel\Sanctum\Sanctum;

/*
|--------------------------------------------------------------------------
| Endpoint delle impostazioni di sistema (ADR 0012)
|--------------------------------------------------------------------------
*/

const TTL_KEY = 'auth.access_token_ttl_minutes';

it('nega l\'accesso ai ruoli diversi da su', function (string $role) {
    Sanctum::actingAs(User::factory()->state(['role' => $role])->create());

    $this->getJson('/api/v1/settings')
        ->assertForbidden()
        ->assertJsonPath('error.code', 'forbidden');
})->with(['admin', 'agent', 'operator']);

it('elenca le impostazioni con valore, default e limiti', function () {
    Sanctum::actingAs(User::factory()->su()->create());

    $this->getJson('/api/v1/settings')
        ->assertOk()
        ->assertJsonFragment([
            'key' => TTL_KEY,
            'group' => 'auth',
            'value' => 5,
            'default' => 5,
            'min' => 1,
            'max' => 60,
            'customized' => false,
        ]);
});

it('modifica un\'impostazione registrando chi l\'ha cambiata', function () {
    $su = User::factory()->su()->create();
    Sanctum::actingAs($su);

    $this->putJson('/api/v1/settings/'.TTL_KEY, ['value' => 10])
        ->assertOk()
        ->assertJsonPath('data.value', 10)
        ->assertJsonPath('data.customized', true)
        ->assertJsonPath('data.updated_by.id', $su->id);

    // Effetto immediato: il servizio restituisce già il nuovo valore.
    expect(app(Settings::class)->int(TTL_KEY))->toBe(10);
});

it('rifiuta un valore fuori dall\'intervallo consentito', function () {
    Sanctum::actingAs(User::factory()->su()->create());

    $this->putJson('/api/v1/settings/'.TTL_KEY, ['value' => 0])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonStructure(['error' => ['details' => ['value']]]);
});

it('restituisce 404 per una chiave inesistente', function () {
    Sanctum::actingAs(User::factory()->su()->create());

    $this->putJson('/api/v1/settings/chiave.inesistente', ['value' => 1])->assertNotFound();
});

it('ripristina il valore predefinito', function () {
    Sanctum::actingAs(User::factory()->su()->create());
    app(Settings::class)->set(TTL_KEY, 20);

    $this->deleteJson('/api/v1/settings/'.TTL_KEY)
        ->assertOk()
        ->assertJsonPath('data.value', 5)
        ->assertJsonPath('data.customized', false);
});

it('applica la nuova durata ai token emessi dopo la modifica', function () {
    app(Settings::class)->set(TTL_KEY, 1);
    $user = User::factory()->create();

    $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('data.expires_in', 60)
        ->json('data.access_token');

    $this->travel(2)->minutes();
    app('auth')->forgetGuards();

    $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
});

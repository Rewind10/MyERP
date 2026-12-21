<?php

use App\Modules\Identity\Models\User;
use Laravel\Sanctum\Sanctum;

/*
|--------------------------------------------------------------------------
| Password temporanea e cambio password
|--------------------------------------------------------------------------
*/

it('blocca le API a chi ha una password temporanea, tranne le rotte per cambiarla', function () {
    Sanctum::actingAs(User::factory()->admin()->mustChangePassword()->create());

    $this->getJson('/api/v1/warehouses')
        ->assertForbidden()
        ->assertJsonPath('error.code', 'password_change_required');

    $this->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.must_change_password', true);
});

it('cambia la password e sblocca l\'applicazione', function () {
    $user = User::factory()->admin()->mustChangePassword()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/auth/password', [
        'current_password' => 'password',
        'password' => 'NuovaPassword1',
        'password_confirmation' => 'NuovaPassword1',
    ])
        ->assertOk()
        ->assertJsonPath('data.must_change_password', false);

    $this->getJson('/api/v1/warehouses')->assertOk();
});

it('rifiuta una password attuale errata o una nuova password debole', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/auth/password', [
        'current_password' => 'sbagliata',
        'password' => 'debole',
        'password_confirmation' => 'debole',
    ])
        ->assertStatus(422)
        ->assertJsonStructure(['error' => ['details' => ['current_password', 'password']]]);
});

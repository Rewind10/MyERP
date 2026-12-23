<?php

use App\Modules\Identity\Models\User;
use Laravel\Sanctum\Sanctum;

/*
|--------------------------------------------------------------------------
| Modalità demo: "Accedi come…", account demo non modificabili, ripristino
|--------------------------------------------------------------------------
*/

/**
 * Attiva la modalità demo con gli account indicati (ruolo => utente), come farebbe
 * il .env del server con DEMO_MODE e le credenziali dei seed_users.
 *
 * @param  array<string, User>  $users
 * @param  list<string>  $roles
 */
function enableDemo(array $users, array $roles = ['admin', 'agent', 'operator']): void
{
    config(['myerp.demo.enabled' => true, 'myerp.demo.roles' => $roles]);
    foreach ($users as $role => $user) {
        config(["myerp.seed_users.{$role}.email" => $user->email]);
    }
}

// Ogni test parte con la modalità demo spenta, qualunque sia il .env di sviluppo:
// i test che la usano la attivano con enableDemo().
beforeEach(function () {
    config(['myerp.demo.enabled' => false]);
});

describe('elenco degli account demo', function () {
    it('è vuoto con la modalità demo spenta', function () {
        $this->getJson('/api/v1/auth/demo-accounts')
            ->assertOk()
            ->assertJsonPath('data.enabled', false)
            ->assertJsonCount(0, 'data.accounts');
    });

    it('elenca gli account demo attivi ed esclude sempre il super admin', function () {
        $admin = User::factory()->admin()->withProfile(['first_name' => 'Marco', 'last_name' => 'Colombo'])->create();
        $agent = User::factory()->create();
        $su = User::factory()->su()->create();
        enableDemo(['admin' => $admin, 'agent' => $agent, 'su' => $su], ['admin', 'agent', 'su']);

        $this->getJson('/api/v1/auth/demo-accounts')
            ->assertOk()
            ->assertJsonPath('data.enabled', true)
            ->assertJsonCount(2, 'data.accounts')
            ->assertJsonPath('data.accounts.0.role', 'admin')
            ->assertJsonPath('data.accounts.0.name', 'Marco Colombo')
            ->assertJsonPath('data.accounts.1.role', 'agent');
    });
});

describe('accesso demo', function () {
    it('entra con l\'account demo del ruolo e imposta il refresh token', function () {
        $operator = User::factory()->operator()->create();
        enableDemo(['operator' => $operator]);

        $response = $this->postJson('/api/v1/auth/demo-login', ['role' => 'operator'])
            ->assertOk()
            ->assertJsonPath('data.user.id', $operator->id)
            ->assertJsonPath('data.token_type', 'Bearer');

        expect($response->getCookie('myerp_refresh', false))->not->toBeNull();
    });

    it('risponde 404 con la modalità demo spenta', function () {
        User::factory()->admin()->create();

        $this->postJson('/api/v1/auth/demo-login', ['role' => 'admin'])
            ->assertNotFound()
            ->assertJsonPath('error.code', 'demo_unavailable');
    });

    it('rifiuta il super admin', function () {
        enableDemo(['su' => User::factory()->su()->create()], ['su']);

        $this->postJson('/api/v1/auth/demo-login', ['role' => 'su'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed');
    });
});

describe('account demo non modificabili', function () {
    it('impediscono il cambio della propria password', function () {
        $agent = User::factory()->create();
        enableDemo(['agent' => $agent]);
        Sanctum::actingAs($agent);

        $this->postJson('/api/v1/auth/password', [
            'current_password' => 'password',
            'password' => 'NuovaPassword1',
            'password_confirmation' => 'NuovaPassword1',
        ])->assertForbidden()->assertJsonPath('error.code', 'demo_account_locked');
    });

    it('non possono essere disattivati né avere una nuova password temporanea', function () {
        $agent = User::factory()->create();
        enableDemo(['agent' => $agent]);
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson("/api/v1/users/{$agent->id}/deactivate")
            ->assertForbidden()
            ->assertJsonPath('error.code', 'demo_account_locked');
        $this->postJson("/api/v1/users/{$agent->id}/reset-password")
            ->assertForbidden()
            ->assertJsonPath('error.code', 'demo_account_locked');

        expect($agent->fresh()->is_active)->toBeTrue();
    });

    it('restano modificabili con la modalità demo spenta', function () {
        $agent = User::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson("/api/v1/users/{$agent->id}/deactivate")->assertOk();
    });
});

describe('ripristino della demo', function () {
    it('si rifiuta con la modalità demo spenta', function () {
        $this->artisan('myerp:demo-reset')->assertFailed();
    });
});

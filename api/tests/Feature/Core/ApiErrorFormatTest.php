<?php

use App\Core\Exceptions\DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Formato uniforme degli errori delle API (ADR 0015)
|--------------------------------------------------------------------------
|
| Le rotte usate qui esistono solo durante i test: ognuna solleva un tipo
| di eccezione per verificare la risposta prodotta da ApiExceptionRenderer.
|
*/

beforeEach(function () {
    Route::prefix('api/v1/_test')->group(function () {
        Route::post('/validation', fn (Request $request) => $request->validate(['email' => 'required|email']));
        Route::get('/domain', fn () => throw new class extends DomainException
        {
            public function errorCode(): string
            {
                return 'test_rule_violated';
            }

            public function userMessage(): string
            {
                return 'Regola violata';
            }
        });
        Route::get('/crash', fn () => throw new RuntimeException('dettaglio interno'));
    });
});

it('restituisce 422 con gli errori per campo', function () {
    $this->postJson('/api/v1/_test/validation', [])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonStructure(['error' => ['code', 'message', 'details' => ['email']]]);
});

it('restituisce 404 per una rotta inesistente', function () {
    $this->getJson('/api/v1/inesistente')
        ->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');
});

it('converte le eccezioni di dominio in 409 con il loro codice', function () {
    $this->getJson('/api/v1/_test/domain')
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'test_rule_violated')
        ->assertJsonPath('error.message', 'Regola violata');
});

it('non espone dettagli interni negli errori imprevisti senza debug', function () {
    config(['app.debug' => false]);

    $this->getJson('/api/v1/_test/crash')
        ->assertStatus(500)
        ->assertJsonPath('error.code', 'server_error')
        ->assertJsonMissing(['message' => 'dettaglio interno']);
});

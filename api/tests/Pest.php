<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Configurazione di Pest
|--------------------------------------------------------------------------
|
| - Feature: test degli endpoint. Usano l'applicazione Laravel completa
|   (TestCase) e RefreshDatabase, che esegue le migrazioni sul database
|   "myerp_test" e annulla le modifiche al termine di ogni test.
| - Unit: test di Actions e regole di dominio, anch'essi con l'applicazione
|   Laravel disponibile (container, configurazione).
| - Arch: test architetturali, non richiedono l'applicazione.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

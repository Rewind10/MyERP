<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabella dei ruoli (ADR 0005).
 *
 * I ruoli sono dati di riferimento fissi, necessari in ogni ambiente (test compresi):
 * vengono inseriti dalla migrazione stessa, non da un seeder. I codici coincidono con
 * i valori dell'enum UserRole, usato nel codice per i controlli.
 */
return new class extends Migration
{
    /**
     * Crea la tabella roles e inserisce i quattro ruoli.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 50);
            $table->timestamps();
        });

        $now = now();
        DB::table('roles')->insert([
            ['code' => 'su', 'name' => 'Super admin', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'admin', 'name' => 'Admin', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'agent', 'name' => 'Agent', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'operator', 'name' => 'Operator', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Elimina la tabella roles.
     */
    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};

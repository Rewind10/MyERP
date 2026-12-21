<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabella dei magazzini (hub) del modulo Inventory.
 *
 * La sede centrale non è un magazzino: verrà introdotta con lo stock (passo 4).
 */
return new class extends Migration
{
    /**
     * Crea la tabella warehouses.
     */
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            // Codice breve e univoco, es. "MAG-MI".
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->string('address', 150);
            $table->string('city', 80);
            // Sigla della provincia, es. "MI".
            $table->char('province', 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Filtri più usati negli elenchi.
            $table->index(['is_active', 'city']);
        });
    }

    /**
     * Elimina la tabella warehouses.
     */
    public function down(): void
    {
        Schema::dropIfExists('warehouses');
    }
};

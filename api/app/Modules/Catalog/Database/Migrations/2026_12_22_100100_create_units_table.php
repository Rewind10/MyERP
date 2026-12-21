<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unità di misura degli articoli (pezzi, confezioni, chilogrammi…).
 */
return new class extends Migration
{
    /**
     * Crea la tabella units.
     */
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            // Sigla breve e univoca, es. "PZ", "KG".
            $table->string('code', 10)->unique();
            $table->string('name', 50);
            // Cifre decimali ammesse nelle quantità: 0 per i pezzi, 3 per i chilogrammi.
            // Non modificabile se l'unità è già usata da un articolo.
            $table->unsignedTinyInteger('decimals')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Elimina la tabella units.
     */
    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};

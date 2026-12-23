<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Categorie degli articoli, su un solo livello.
 */
return new class extends Migration
{
    /**
     * Crea la tabella categories.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('description', 255)->nullable();
            // Una categoria disattivata non è proponibile per i nuovi articoli;
            // gli articoli che già la usano la mantengono.
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Elimina la tabella categories.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};

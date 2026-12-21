<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Articoli del catalogo. Niente prezzi: la demo gestisce solo quantità.
 */
return new class extends Migration
{
    /**
     * Crea la tabella articles.
     */
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            // Codice articolo univoco, es. "CAN-0001".
            $table->string('sku', 30)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            // restrictOnDelete: categorie e unità non si eliminano finché sono usate.
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            // Codice a barre EAN-13 facoltativo; univoco quando presente
            // (in MySQL un indice UNIQUE ammette più valori NULL).
            $table->char('barcode', 13)->nullable()->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Filtri più usati negli elenchi.
            $table->index(['is_active', 'category_id']);
            $table->index('name');
        });
    }

    /**
     * Elimina la tabella articles.
     */
    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};

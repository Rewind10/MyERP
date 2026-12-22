<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Righe degli ordini di rifornimento: un articolo per riga, con la quantità richiesta
 * nell'unità di misura dell'articolo.
 */
return new class extends Migration
{
    /**
     * Crea la tabella replenishment_order_lines.
     */
    public function up(): void
    {
        Schema::create('replenishment_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('replenishment_orders')->cascadeOnDelete();
            $table->foreignId('article_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->timestamps();

            // Un articolo compare una sola volta per ordine; l'indice serve anche
            // al calcolo delle quantità in corso per articolo.
            $table->unique(['order_id', 'article_id']);
            $table->index('article_id');
        });
    }

    /**
     * Elimina la tabella replenishment_order_lines.
     */
    public function down(): void
    {
        Schema::dropIfExists('replenishment_order_lines');
    }
};

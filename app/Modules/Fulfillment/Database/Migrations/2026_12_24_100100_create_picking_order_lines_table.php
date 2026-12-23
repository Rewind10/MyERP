<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Righe degli ordini di prelievo: un articolo per riga, con la quantità nell'unità di
 * misura dell'articolo.
 */
return new class extends Migration
{
    /**
     * Crea la tabella picking_order_lines.
     */
    public function up(): void
    {
        Schema::create('picking_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('picking_orders')->cascadeOnDelete();
            $table->foreignId('article_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->timestamps();

            $table->unique(['order_id', 'article_id']);
            $table->index('article_id');
        });
    }

    /**
     * Elimina la tabella picking_order_lines.
     */
    public function down(): void
    {
        Schema::dropIfExists('picking_order_lines');
    }
};

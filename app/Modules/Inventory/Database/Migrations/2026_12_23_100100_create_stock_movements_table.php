<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Movimenti di magazzino (ADR 0006): registro in sola aggiunta di ogni variazione
 * di giacenza o impegnato, traccia di audit dello stock.
 *
 * Articolo, hub e agent sono ripetuti dalla giacenza per filtrare il registro senza join.
 * Il riferimento all'ordine (reference_type, reference_id) si usa dai passi 5 e 6.
 */
return new class extends Migration
{
    /**
     * Crea la tabella stock_movements.
     */
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_level_id')->constrained()->restrictOnDelete();
            $table->foreignId('article_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('users')->restrictOnDelete();
            // Tipo (StockMovementType) e, per le rettifiche, causale (AdjustmentReason).
            $table->string('type', 30);
            $table->string('reason', 30)->nullable();
            // Variazioni con segno e giacenza risultante dopo il movimento.
            $table->decimal('on_hand_change', 12, 3);
            $table->decimal('reserved_change', 12, 3)->default(0);
            $table->decimal('on_hand_after', 12, 3);
            $table->string('note', 500)->nullable();
            $table->nullableMorphs('reference');
            // Utente che ha registrato il movimento (vuoto per i dati di esempio).
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['article_id', 'created_at']);
            $table->index(['type', 'created_at']);
            $table->index('agent_id');
            $table->index('warehouse_id');
        });
    }

    /**
     * Elimina la tabella stock_movements.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};

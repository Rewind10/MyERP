<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Storico dei cambi di stato degli ordini di rifornimento (ADR 0007), in sola aggiunta:
 * stato precedente, nuovo stato, utente, nota (es. motivo del rifiuto) e data.
 */
return new class extends Migration
{
    /**
     * Crea la tabella replenishment_status_changes.
     */
    public function up(): void
    {
        Schema::create('replenishment_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('replenishment_orders')->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at']);
        });
    }

    /**
     * Elimina la tabella replenishment_status_changes.
     */
    public function down(): void
    {
        Schema::dropIfExists('replenishment_status_changes');
    }
};

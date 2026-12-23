<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ordini di rifornimento: l'agent chiede merce alla sede centrale (ADR 0007).
 *
 * Il numero leggibile (RIF-2026-00001) si assegna all'invio, con un progressivo per anno:
 * le bozze eliminate non lasciano buchi nella numerazione.
 * Una sola bozza per agent: draft_agent_key vale l'agent solo per le bozze (NULL altrimenti)
 * e l'indice univoco su di essa lo garantisce anche con richieste contemporanee.
 */
return new class extends Migration
{
    /**
     * Crea la tabella replenishment_orders.
     */
    public function up(): void
    {
        Schema::create('replenishment_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedInteger('sequence')->nullable();
            $table->string('number', 20)->nullable()->unique();
            // Agent (utente del modulo Identity) e suo hub, a cui è destinata la merce.
            $table->foreignId('agent_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->string('status', 20);
            $table->string('notes', 1000)->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->unsignedBigInteger('draft_agent_key')->nullable()
                ->storedAs("if(status = 'draft', agent_id, null)");
            $table->timestamps();

            $table->unique(['year', 'sequence']);
            $table->unique('draft_agent_key');
            $table->index(['agent_id', 'status']);
            $table->index(['warehouse_id', 'status']);
            $table->index(['status', 'submitted_at']);
        });
    }

    /**
     * Elimina la tabella replenishment_orders.
     */
    public function down(): void
    {
        Schema::dropIfExists('replenishment_orders');
    }
};

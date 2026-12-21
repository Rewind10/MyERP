<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Associazione molti-a-molti tra customer e agent.
 *
 * Un customer può restare senza agent: in quel caso lo riassegna un admin.
 */
return new class extends Migration
{
    /**
     * Crea la tabella customer_agent.
     */
    public function up(): void
    {
        Schema::create('customer_agent', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            // Agent (utente del modulo Identity).
            $table->foreignId('agent_id')->constrained('users')->restrictOnDelete();
            // Chi ha creato l'associazione: l'agent stesso alla creazione del customer, o un admin.
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['customer_id', 'agent_id']);
            // Elenco dei customer di un agent.
            $table->index('agent_id');
        });
    }

    /**
     * Elimina la tabella customer_agent.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_agent');
    }
};

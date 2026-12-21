<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Articoli assegnati agli agent, con la giacenza massima consentita.
 *
 * Un articolo assegnato è ordinabile dall'agent alla sede (passo 5) entro il massimo:
 * giacenza + in transito + ordini in corso + quantità richiesta ≤ max_stock.
 * Rimuovere l'assegnazione elimina la riga: la giacenza vive nelle tabelle di stock.
 */
return new class extends Migration
{
    /**
     * Crea la tabella article_assignments.
     */
    public function up(): void
    {
        Schema::create('article_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->restrictOnDelete();
            // Agent (utente del modulo Identity).
            $table->foreignId('agent_id')->constrained('users')->restrictOnDelete();
            // Quantità nell'unità di misura dell'articolo, fino a 3 decimali.
            $table->decimal('max_stock', 12, 3);
            // Admin che ha creato o modificato per ultimo l'assegnazione.
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Un articolo si assegna una sola volta allo stesso agent;
            // l'indice serve anche agli elenchi per articolo.
            $table->unique(['article_id', 'agent_id']);
            // Elenco degli articoli di un agent.
            $table->index('agent_id');
        });
    }

    /**
     * Elimina la tabella article_assignments.
     */
    public function down(): void
    {
        Schema::dropIfExists('article_assignments');
    }
};

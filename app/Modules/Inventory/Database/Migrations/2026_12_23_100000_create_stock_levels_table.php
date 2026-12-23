<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Giacenze per ubicazione + agent + articolo (ADR 0006).
 *
 * - Sede centrale: warehouse_id e agent_id vuoti.
 * - Hub: warehouse_id e agent_id valorizzati (lo stock di un hub è suddiviso per agent).
 *
 * L'unicità usa due colonne calcolate (vuoto → 0), perché MySQL considera distinti
 * i valori NULL in un indice univoco: senza, la sede potrebbe avere più righe per articolo.
 * `available` (giacenza − impegnato) è calcolata dal database, così si può filtrare
 * e ordinare senza ripetere la formula.
 */
return new class extends Migration
{
    /**
     * Crea la tabella stock_levels con i vincoli sulle quantità.
     */
    public function up(): void
    {
        Schema::create('stock_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained()->restrictOnDelete();
            // Agent (utente del modulo Identity) a cui appartiene la giacenza nell'hub.
            $table->foreignId('agent_id')->nullable()->constrained('users')->restrictOnDelete();
            // Quantità nell'unità di misura dell'articolo, fino a 3 decimali.
            $table->decimal('on_hand', 12, 3)->default(0);
            $table->decimal('reserved', 12, 3)->default(0);
            $table->decimal('available', 12, 3)->storedAs('on_hand - reserved');
            $table->unsignedBigInteger('warehouse_key')->storedAs('ifnull(warehouse_id, 0)');
            $table->unsignedBigInteger('agent_key')->storedAs('ifnull(agent_id, 0)');
            $table->timestamps();

            $table->unique(['article_id', 'warehouse_key', 'agent_key']);
            // Giacenze di un agent e di un hub.
            $table->index('agent_id');
            $table->index('warehouse_id');
        });

        // Vincoli sulle quantità: giacenza e impegnato mai negativi, impegnato entro la giacenza.
        DB::statement('ALTER TABLE stock_levels ADD CONSTRAINT stock_levels_on_hand_check CHECK (on_hand >= 0)');
        DB::statement('ALTER TABLE stock_levels ADD CONSTRAINT stock_levels_reserved_check CHECK (reserved >= 0 AND reserved <= on_hand)');
    }

    /**
     * Elimina la tabella stock_levels.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_levels');
    }
};

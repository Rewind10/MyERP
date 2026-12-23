<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ordini di prelievo: l'agent fa spedire merce dalla propria giacenza nell'hub a un suo
 * cliente (ADR 0007). Colonne comuni agli ordini come replenishment_orders (numero per
 * anno, una sola bozza per agent con draft_agent_key univoca).
 *
 * L'indirizzo di spedizione è copiato dal cliente (ship_*) alla scelta del cliente e
 * aggiornato all'invio: un ordine inviato resta corretto anche se poi il cliente cambia.
 */
return new class extends Migration
{
    /**
     * Crea la tabella picking_orders.
     */
    public function up(): void
    {
        Schema::create('picking_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedInteger('sequence')->nullable();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('agent_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('ship_business_name', 150);
            $table->string('ship_address', 150);
            $table->string('ship_postal_code', 5);
            $table->string('ship_city', 100);
            $table->string('ship_province', 2);
            $table->string('status', 20);
            $table->string('notes', 1000)->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('prepared_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->unsignedBigInteger('draft_agent_key')->nullable()
                ->storedAs("if(status = 'draft', agent_id, null)");
            $table->timestamps();

            $table->unique(['year', 'sequence']);
            $table->unique('draft_agent_key');
            $table->index(['agent_id', 'status']);
            $table->index(['warehouse_id', 'status']);
            $table->index(['status', 'submitted_at']);
            $table->index('customer_id');
        });
    }

    /**
     * Elimina la tabella picking_orders.
     */
    public function down(): void
    {
        Schema::dropIfExists('picking_orders');
    }
};

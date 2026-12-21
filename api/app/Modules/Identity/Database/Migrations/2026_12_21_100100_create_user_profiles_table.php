<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anagrafica delle persone collegate agli account (relazione 1:1 con users).
 *
 * warehouse_id: magazzino di appartenenza, obbligatorio per agent e operator
 * (regola applicata in validazione), vuoto per su e admin.
 * La chiave esterna verso warehouses (modulo Inventory) garantisce l'integrità dei dati;
 * nel codice il modulo Identity legge i magazzini solo tramite il contratto di Inventory.
 */
return new class extends Migration
{
    /**
     * Crea la tabella user_profiles.
     */
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->restrictOnDelete();
            $table->timestamps();

            // Ordinamento e ricerca per cognome e nome negli elenchi.
            $table->index(['last_name', 'first_name']);
        });
    }

    /**
     * Elimina la tabella user_profiles.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};

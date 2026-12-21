<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer: destinatari degli ordini di prelievo, creati dagli agent.
 */
return new class extends Migration
{
    /**
     * Crea la tabella customers.
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('business_name', 150);
            // Partita IVA italiana: 11 cifre, univoca (un duplicato è rifiutato).
            $table->char('vat_number', 11)->unique();
            // Indirizzo di spedizione.
            $table->string('address', 150);
            $table->char('postal_code', 5);
            $table->string('city', 80);
            $table->char('province', 2);
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('notes')->nullable();
            // Solo l'admin disattiva un customer; disattivato non riceverà ordini di prelievo.
            $table->boolean('is_active')->default(true);
            // Agent che ha creato il customer (utente del modulo Identity).
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('business_name');
            $table->index(['is_active', 'city']);
        });
    }

    /**
     * Elimina la tabella customers.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabella delle impostazioni di sistema modificate dal "su" (ADR 0012).
 *
 * Contiene solo i valori personalizzati: per le chiavi assenti vale il
 * default di config/myerp.php.
 */
return new class extends Migration
{
    /**
     * Crea la tabella settings.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            // Chiave dell'impostazione, es. "auth.access_token_ttl_minutes": unica.
            $table->string('key', 100)->unique();
            // Valore in JSON per conservarne il tipo.
            $table->json('value');
            // Utente che ha eseguito l'ultima modifica (null se impostato da sistema).
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Elimina la tabella settings.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};

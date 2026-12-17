<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabella dei refresh token (ADR 0004).
 */
return new class extends Migration
{
    /**
     * Crea la tabella refresh_tokens.
     */
    public function up(): void
    {
        Schema::create('refresh_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Identifica tutti i token nati dallo stesso login: serve a revocarli insieme.
            $table->uuid('family_id')->index();
            // Hash SHA-256 (64 caratteri esadecimali) del token: il valore in chiaro non è salvato.
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            // Token che ha sostituito questo durante la rotazione.
            $table->foreignId('replaced_by_id')->nullable()->constrained('refresh_tokens')->nullOnDelete();
            // Informazioni sul client, utili per l'audit (45 caratteri: lunghezza massima di un IPv6).
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Elimina la tabella refresh_tokens.
     */
    public function down(): void
    {
        Schema::dropIfExists('refresh_tokens');
    }
};

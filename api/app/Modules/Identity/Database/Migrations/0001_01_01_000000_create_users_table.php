<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabella degli account (modulo Identity): solo i dati di accesso.
 *
 * L'anagrafica della persona (nome, cognome, magazzino) sta in user_profiles:
 * l'account serve ad autenticarsi, il profilo descrive la persona.
 * L'email resta qui perché è l'identificativo del login; il ruolo perché decide i permessi.
 *
 * La data "0001_01_01" garantisce che venga eseguita prima delle tabelle che fanno
 * riferimento agli utenti (es. settings); viene dopo "roles" per ordine alfabetico.
 */
return new class extends Migration
{
    /**
     * Crea la tabella users.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('password');
            // Ruolo: non eliminabile finché assegnato (restrictOnDelete).
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            // Un account disattivato non può effettuare il login.
            $table->boolean('is_active')->default(true);
            // Password temporanea: al prossimo accesso va cambiata.
            $table->boolean('must_change_password')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Elimina la tabella users.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};

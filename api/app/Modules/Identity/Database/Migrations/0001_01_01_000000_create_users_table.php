<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabella degli utenti (modulo Identity).
 *
 * Sostituisce la migrazione di default di Laravel: le tabelle "sessions" e
 * "password_reset_tokens" non servono, perché le API sono stateless e il
 * recupero password è fuori dalla versione base.
 *
 * La data "0001_01_01" garantisce che venga eseguita prima delle tabelle
 * che fanno riferimento agli utenti (es. settings).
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
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            // Valori dell'enum UserRole: su, admin, agent, operator.
            $table->string('role', 20)->index();
            // Un utente disattivato non può effettuare il login.
            $table->boolean('is_active')->default(true);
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

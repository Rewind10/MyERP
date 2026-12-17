<?php

namespace App\Modules\Identity\Models;

use App\Modules\Identity\Database\Factories\UserFactory;
use App\Modules\Identity\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Utente dell'applicazione.
 *
 * - HasApiTokens (Sanctum): gestione degli access token (ADR 0004);
 * - role: ruolo dell'utente, convertito nell'enum UserRole;
 * - is_active: un utente disattivato non può effettuare il login.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property UserRole $role
 * @property bool $is_active
 */
#[Fillable(['name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Conversione dei campi.
     *
     * Il cast "hashed" applica automaticamente l'hash bcrypt alla password
     * quando viene assegnata: la password non è mai salvata in chiaro.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Email sempre salvata in minuscolo: il login non dipende da maiuscole/minuscole
     * e l'indice univoco non ammette duplicati che differiscono solo per il case.
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $value) => mb_strtolower(trim($value)));
    }

    /**
     * Refresh token emessi per l'utente.
     *
     * @return HasMany<RefreshToken, $this>
     */
    public function refreshTokens(): HasMany
    {
        return $this->hasMany(RefreshToken::class);
    }

    /**
     * Indica se l'utente ha il ruolo indicato.
     */
    public function hasRole(UserRole $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Factory del modello: si trova nel modulo e non in database/factories,
     * quindi va indicata esplicitamente.
     */
    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }
}

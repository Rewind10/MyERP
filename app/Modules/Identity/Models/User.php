<?php

namespace App\Modules\Identity\Models;

use App\Modules\Identity\Database\Factories\UserFactory;
use App\Modules\Identity\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * Account dell'applicazione: dati di accesso, ruolo e stato.
 * L'anagrafica (nome, cognome, magazzino) sta nel profilo (UserProfile).
 *
 * - HasApiTokens (Sanctum): gestione degli access token (ADR 0004);
 * - role: ruolo come enum UserRole, salvato come chiave esterna role_id verso "roles";
 * - name: nome e cognome letti dal profilo;
 * - is_active: un account disattivato non può effettuare il login;
 * - must_change_password: password temporanea, da cambiare al prossimo accesso.
 *
 * Ruolo e profilo sono sempre caricati insieme all'utente ($with): servono in quasi
 * ogni richiesta e così negli elenchi non si genera il problema N+1.
 *
 * @property int $id
 * @property string $email
 * @property string $password
 * @property int $role_id
 * @property UserRole $role
 * @property-read string $name
 * @property bool $is_active
 * @property bool $must_change_password
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Role $roleModel
 * @property-read UserProfile|null $profile
 */
#[Fillable(['email', 'password', 'role', 'is_active', 'must_change_password'])]
#[Hidden(['password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Relazioni caricate sempre con l'utente.
     *
     * @var list<string>
     */
    protected $with = ['roleModel', 'profile'];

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
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * Ruolo come enum: in lettura dal ruolo collegato, in scrittura imposta role_id.
     *
     * @return Attribute<UserRole, UserRole|string>
     */
    protected function role(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->roleModel->toEnum(),
            set: fn (UserRole|string $value) => [
                'role_id' => Role::idFor($value instanceof UserRole ? $value : UserRole::from($value)),
            ],
        );
    }

    /**
     * Nome e cognome dal profilo (vuoto se il profilo non esiste ancora).
     *
     * @return Attribute<string, never>
     */
    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->profile?->fullName() ?? '');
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
     * Ruolo collegato (tabella roles).
     *
     * @return BelongsTo<Role, $this>
     */
    public function roleModel(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * Anagrafica della persona.
     *
     * @return HasOne<UserProfile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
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

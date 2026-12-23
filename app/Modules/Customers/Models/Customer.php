<?php

namespace App\Modules\Customers\Models;

use App\Modules\Customers\Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Customer: destinatario degli ordini di prelievo.
 *
 * Gli agent associati sono utenti del modulo Identity: qui si tengono solo i loro id
 * (CustomerAgent) e i loro dati si leggono tramite il contratto UserDirectory.
 *
 * @property int $id
 * @property string $business_name
 * @property string $vat_number
 * @property string $address
 * @property string $postal_code
 * @property string $city
 * @property string $province
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $notes
 * @property bool $is_active
 * @property int|null $created_by
 * @property int|null $agents_count conteggio degli agent associati (withCount con alias)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'business_name', 'vat_number', 'address', 'postal_code', 'city', 'province',
    'email', 'phone', 'notes', 'is_active', 'created_by',
])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * Associazioni con gli agent.
     *
     * @return HasMany<CustomerAgent, $this>
     */
    public function agentLinks(): HasMany
    {
        return $this->hasMany(CustomerAgent::class);
    }

    /**
     * Solo i customer associati all'agent indicato.
     *
     * @param  Builder<Customer>  $query
     * @return Builder<Customer>
     */
    public function scopeOfAgent(Builder $query, int $agentId): Builder
    {
        return $query->whereIn('id', CustomerAgent::customerIdsOf($agentId));
    }

    /**
     * Factory del modello, nel modulo.
     */
    protected static function newFactory(): CustomerFactory
    {
        return CustomerFactory::new();
    }
}

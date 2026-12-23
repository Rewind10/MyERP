<?php

namespace App\Modules\Customers\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Associazione tra un customer e un agent (tabella customer_agent).
 *
 * @property int $id
 * @property int $customer_id
 * @property int $agent_id
 * @property int|null $assigned_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['customer_id', 'agent_id', 'assigned_by'])]
class CustomerAgent extends Model
{
    /**
     * @var string
     */
    protected $table = 'customer_agent';

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Sottoquery con gli id dei customer associati a un agent, da usare con whereIn:
     * condivisa dallo scope Customer::ofAgent() e dal filtro agent_id degli elenchi.
     *
     * @return Builder<CustomerAgent>
     */
    public static function customerIdsOf(int $agentId): Builder
    {
        return self::query()->select('customer_id')->where('agent_id', $agentId);
    }
}

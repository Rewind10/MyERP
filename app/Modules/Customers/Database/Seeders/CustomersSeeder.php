<?php

namespace App\Modules\Customers\Database\Seeders;

use App\Modules\Customers\Database\Factories\DemoData;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Models\CustomerAgent;
use App\Modules\Customers\Support\PartitaIva;
use App\Modules\Identity\Contracts\UserDirectory;
use Illuminate\Database\Seeder;

/**
 * Customer di esempio per la demo: 30 aziende di fantasia (DemoData), create dagli
 * agent attivi e associate a chi le ha create; circa un customer su cinque è condiviso
 * con un secondo agent. Eseguito solo se non ci sono ancora customer.
 * Va eseguito dopo IdentitySeeder (servono gli agent).
 */
class CustomersSeeder extends Seeder
{
    /**
     * Esegue il seeder.
     */
    public function run(UserDirectory $users): void
    {
        $agentIds = $users->activeAgentIds();
        if ($agentIds === [] || Customer::query()->exists()) {
            return;
        }

        foreach (DemoData::BUSINESS_NAMES as $index => $name) {
            $creator = $this->pick($agentIds);
            $customer = Customer::factory()->create([
                'business_name' => $name,
                'email' => DemoData::email($name),
                // Partite IVA progressive, valide ma con codice d'ufficio mai assegnato.
                'vat_number' => PartitaIva::fromDigits(DemoData::vatDigits($index + 1)),
                'created_by' => $creator,
            ]);
            CustomerAgent::query()->create(['customer_id' => $customer->id, 'agent_id' => $creator, 'assigned_by' => $creator]);

            $others = array_values(array_diff($agentIds, [$creator]));
            if ($others !== [] && random_int(1, 5) === 1) {
                CustomerAgent::query()->create([
                    'customer_id' => $customer->id,
                    'agent_id' => $this->pick($others),
                ]);
            }
        }
    }

    /**
     * Elemento casuale di una lista non vuota.
     *
     * @param  list<int>  $list
     */
    private function pick(array $list): int
    {
        return $list[random_int(0, count($list) - 1)];
    }
}

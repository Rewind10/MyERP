<?php

namespace App\Modules\Customers\Database\Factories;

use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Models\CustomerAgent;
use App\Modules\Customers\Support\PartitaIva;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Factory dei customer per test e dati di esempio.
 *
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @var class-string<Customer>
     */
    protected $model = Customer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_name' => fake()->company(),
            'vat_number' => PartitaIva::fromDigits(fake()->unique()->numerify('##########')),
            'address' => fake()->streetAddress(),
            'postal_code' => fake()->numerify('#####'),
            'city' => fake()->city(),
            'province' => Str::upper(fake()->lexify('??')),
            'email' => fake()->companyEmail(),
            'phone' => null,
            'notes' => null,
            'is_active' => true,
        ];
    }

    /** Customer disattivato. */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /**
     * Customer associato agli agent indicati.
     *
     * @param  list<int>  $agentIds
     */
    public function forAgents(array $agentIds): static
    {
        return $this->afterCreating(function (Customer $customer) use ($agentIds) {
            foreach ($agentIds as $agentId) {
                CustomerAgent::query()->create(['customer_id' => $customer->id, 'agent_id' => $agentId]);
            }
        });
    }
}

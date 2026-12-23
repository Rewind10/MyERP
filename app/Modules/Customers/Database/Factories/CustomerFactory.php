<?php

namespace App\Modules\Customers\Database\Factories;

use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Models\CustomerAgent;
use App\Modules\Customers\Support\PartitaIva;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory dei customer per test e dati di esempio, con soli dati di fantasia (DemoData).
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
        $name = fake()->randomElement(DemoData::BUSINESS_NAMES);
        [$city, $province, $postalCode] = fake()->randomElement(DemoData::CITIES);

        return [
            'business_name' => $name,
            'vat_number' => PartitaIva::fromDigits(DemoData::vatDigits(fake()->unique()->numberBetween(1, 9999999))),
            'address' => fake()->randomElement(DemoData::STREETS).' '.fake()->numberBetween(1, 150),
            'postal_code' => $postalCode,
            'city' => $city,
            'province' => $province,
            'email' => DemoData::email($name),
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

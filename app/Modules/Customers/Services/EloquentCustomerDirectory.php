<?php

namespace App\Modules\Customers\Services;

use App\Modules\Customers\Contracts\CustomerDirectory;
use App\Modules\Customers\Data\CustomerSummary;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Models\CustomerAgent;

/**
 * Implementazione del contratto CustomerDirectory sui modelli del modulo Customers.
 */
class EloquentCustomerDirectory implements CustomerDirectory
{
    /**
     * {@inheritDoc}
     */
    public function isActiveCustomerOf(int $customerId, int $agentId): bool
    {
        return Customer::query()
            ->whereKey($customerId)
            ->where('is_active', true)
            ->whereIn('id', CustomerAgent::customerIdsOf($agentId))
            ->exists();
    }

    /**
     * {@inheritDoc}
     */
    public function activeIdsOf(int $agentId): array
    {
        /** @var list<int> $ids */
        $ids = Customer::query()
            ->where('is_active', true)
            ->whereIn('id', CustomerAgent::customerIdsOf($agentId))
            ->orderBy('id')
            ->pluck('id')
            ->all();

        return $ids;
    }

    /**
     * {@inheritDoc}
     */
    public function summariesByIds(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        return Customer::query()
            ->whereKey(array_values(array_unique($customerIds)))
            ->get()
            ->mapWithKeys(fn (Customer $customer) => [$customer->id => new CustomerSummary(
                id: $customer->id,
                businessName: $customer->business_name,
                address: $customer->address,
                postalCode: $customer->postal_code,
                city: $customer->city,
                province: $customer->province,
                isActive: $customer->is_active,
            )])
            ->all();
    }
}

<?php

namespace App\Modules\Customers\Data;

/**
 * Dati essenziali di un cliente esposti agli altri moduli (contratto CustomerDirectory):
 * ragione sociale e indirizzo di spedizione, senza dipendere dai modelli di Customers.
 */
final readonly class CustomerSummary
{
    public function __construct(
        public int $id,
        public string $businessName,
        public string $address,
        public string $postalCode,
        public string $city,
        public string $province,
        public bool $isActive,
    ) {}
}

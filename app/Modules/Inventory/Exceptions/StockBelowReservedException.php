<?php

namespace App\Modules\Inventory\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * La rettifica porterebbe la giacenza sotto la quantità impegnata dagli ordini in corso.
 */
class StockBelowReservedException extends DomainException
{
    /**
     * @param  string  $reserved  quantità impegnata, con tre decimali
     */
    public function __construct(private readonly string $reserved)
    {
        parent::__construct();
    }

    public function errorCode(): string
    {
        return 'stock_below_reserved';
    }

    public function userMessage(): string
    {
        return __('errors.stock_below_reserved', ['reserved' => rtrim(rtrim($this->reserved, '0'), '.')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return ['reserved' => $this->reserved];
    }
}

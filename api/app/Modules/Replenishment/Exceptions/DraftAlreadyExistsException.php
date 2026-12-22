<?php

namespace App\Modules\Replenishment\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * L'agent ha già una bozza di ordine di rifornimento: se ne può avere una sola.
 */
class DraftAlreadyExistsException extends DomainException
{
    /**
     * @param  int  $orderId  bozza esistente
     */
    public function __construct(private readonly int $orderId)
    {
        parent::__construct();
    }

    public function errorCode(): string
    {
        return 'draft_already_exists';
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return ['order_id' => $this->orderId];
    }
}

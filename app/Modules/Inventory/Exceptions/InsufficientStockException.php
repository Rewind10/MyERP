<?php

namespace App\Modules\Inventory\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * Il disponibile non basta per impegnare o spedire le quantità richieste
 * (es. una rettifica o un altro ordine lo ha ridotto nel frattempo).
 */
class InsufficientStockException extends DomainException
{
    /**
     * @param  list<int>  $articleIds  articoli con disponibile insufficiente
     */
    public function __construct(private readonly array $articleIds)
    {
        parent::__construct();
    }

    public function errorCode(): string
    {
        return 'insufficient_stock';
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return ['article_ids' => $this->articleIds];
    }
}
